<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Application\Services\Battle\BattleActionLocks;
use App\Modules\Battle\Application\Services\Combat\BattleEffectService;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Domain\Events\BattleUpdated;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Фоновый тик DoT (яд, кровотечение, ожог) на монстрах активных боёв — урон идёт, даже когда никто не бьёт.
 * Ленивый расчёт при ударе игрока остаётся: обе стороны блокируют строки и сдвигают last_tick_at,
 * поэтому тик никогда не снимается дважды.
 */
final class TickMonsterDots
{
    public function __construct(
        private readonly BattleEffectService $effectService,
        private readonly BattleActionLocks $locks,
    ) {}

    /** @return int сколько монстров получили урон или потеряли эффект */
    public function execute(CarbonInterface $now, int $logEverySeconds): int
    {
        $processed = 0;
        foreach ($this->dueMonsters($now) as $monsterId => $item) {
            try {
                if ($this->tickMonster($item['battleId'], $monsterId, $item['sourceIds'], $now, $logEverySeconds)) {
                    $processed++;
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $processed;
    }

    /**
     * Монстры активных боёв, у которых наступил хотя бы один тик DoT или эффект истёк.
     *
     * @return array<int, array{battleId: int, sourceIds: list<int>}>
     */
    private function dueMonsters(CarbonInterface $now): array
    {
        $rows = MonsterActiveEffect::query()
            ->join('battle_details', 'battle_details.location_monster_id', '=', 'monster_active_effects.location_monster_id')
            ->join('battles', 'battles.id', '=', 'battle_details.battle_id')
            ->whereIn('monster_active_effects.type', ActiveEffectType::dotTypes())
            ->where('battles.status', BattleStatus::ACTIVE)
            ->where('battle_details.status', BattleDetailStatus::LIFE)
            ->where(fn ($query) => $query
                ->whereNull('monster_active_effects.battle_id')
                ->orWhereColumn('monster_active_effects.battle_id', 'battle_details.battle_id'))
            ->with('effect:id,tick_interval')
            ->get([
                'monster_active_effects.*',
                'battle_details.battle_id as detail_battle_id',
            ]);

        $due = [];
        foreach ($rows as $effect) {
            $lastTickAt = $effect->last_tick_at ?? $effect->applied_at ?? $effect->created_at ?? $now;
            $tickSeconds = max(1, (int) ($effect->effect?->tick_interval ?: 1));
            $isDue = $lastTickAt->copy()->addSeconds($tickSeconds)->lte($now)
                || ($effect->expires_at !== null && $effect->expires_at->lte($now));
            if (! $isDue) {
                continue;
            }

            $monsterId = (int) $effect->location_monster_id;
            // Один спавн в нескольких активных боях — берём самый свежий бой.
            $battleId = max((int) $effect->detail_battle_id, $due[$monsterId]['battleId'] ?? 0);
            $sourceIds = $due[$monsterId]['sourceIds'] ?? [];
            if ($effect->source_user_id !== null) {
                $sourceIds[] = (int) $effect->source_user_id;
            }
            $due[$monsterId] = ['battleId' => $battleId, 'sourceIds' => array_values(array_unique($sourceIds))];
        }

        return $due;
    }

    /** @param  list<int>  $sourceIds */
    private function tickMonster(int $battleId, int $monsterId, array $sourceIds, CarbonInterface $now, int $logEverySeconds): bool
    {
        // Те же пользователи, что лочит удар игрока, и в том же порядке: тик и удар идут строго по очереди.
        $userIds = collect($this->locks->userIds($battleId, $sourceIds[0] ?? 0))
            ->merge($sourceIds)->filter()->unique()->sort()->values()->all();

        $result = DB::transaction(function () use ($battleId, $monsterId, $userIds, $sourceIds, $now, $logEverySeconds): ?array {
            $users = $this->locks->users($userIds);
            $sources = Player::query()
                ->whereIn('user_id', $sourceIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->each(fn (Player $player) => $player->setRelation('user', $users->get($player->user_id)))
                ->keyBy('user_id')
                ->all();

            $battle = Battle::query()->whereKey($battleId)->lockForUpdate()->first();
            $monster = MonsterOnLocation::query()->with('monster')->whereKey($monsterId)->lockForUpdate()->first();
            if ($battle === null || ! $battle->status->isActive() || $monster === null || $monster->hp_now <= 0) {
                return null;
            }

            $xpMultipliers = array_map(
                static fn (Player $player): float => (float) ($player->user?->currentLocation?->dungeon?->xp_multiplier ?? 1.0),
                $sources,
            );

            $tick = $this->effectService->tickMonsterDots($monster, $battle, $now, $logEverySeconds, $sources, $xpMultipliers);
            if (! $tick['changed'] && $tick['log'] === '') {
                return null;
            }

            $monster->save();
            if ($tick['log'] !== '') {
                $battle->increment('rounds');
                BattleRound::query()->create([
                    'battle_id' => $battle->id,
                    'round_number' => $battle->rounds,
                    'user_id' => $tick['userId'] ?? $userIds[0] ?? null,
                    'location_monster_id' => $monster->id,
                    'action' => $tick['log'],
                ]);
            }

            return ['battleId' => $battle->id];
        }, attempts: 3);

        if ($result === null) {
            return false;
        }

        // userId null — сигнал не от игрока: обновятся все участники, включая одиночный бой.
        try {
            BattleUpdated::dispatch($result['battleId'], null);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return true;
    }
}
