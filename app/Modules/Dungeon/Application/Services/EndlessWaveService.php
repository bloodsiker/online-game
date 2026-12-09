<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Dungeon\Domain\Contracts\DungeonRecordRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonCheckpointReward;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonWavePool;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Бесконечный survival («Бездонный Колодец»).
 *
 * Арена — все локации данжа, центр (`first_location_id`) безопасен. Волна спавнится по внешним клеткам,
 * сила мобов растёт множителем от номера волны (`monster_on_locations.power`). Когда на арене не осталось
 * живых мобов похода, волна считается зачищенной: золото волны идёт в накопление каждой сессии похода,
 * обновляется рекорд, а на контрольной точке накопление и сундуки выдаются сразу. Следующая волна — только
 * по действию игрока в центре. Методы вызываются под блокировками пользователей похода (см. DungeonCoordinator).
 */
final readonly class EndlessWaveService
{
    /** Доплата силы Стражу за этаж: этаж 10 — ×1.3, 20 — ×1.6, 30 — ×1.9 сверх общего множителя волны. */
    private const BOSS_POWER_PER_WAVE = 0.03;

    /** То же для уворота/крита Стража. */
    private const BOSS_CHANCE_PER_WAVE = 0.015;

    public function __construct(
        private BackpackService $backpackService,
        private DungeonRewardService $rewardService,
        private DungeonRecordRepository $recordRepository,
        private ChatService $chatService,
    ) {}

    public function power(Dungeon $dungeon, int $wave): float
    {
        return 1 + (float) $dungeon->power_per_wave * max(0, $wave - 1);
    }

    public function chancePower(Dungeon $dungeon, int $wave): float
    {
        return 1 + (float) $dungeon->chance_per_wave * max(0, $wave - 1);
    }

    public function monstersForWave(Dungeon $dungeon, int $wave, int $participants): int
    {
        $step = max(1, (int) $dungeon->wave_monsters_step);
        $count = min(
            max(1, (int) $dungeon->wave_monsters_max),
            (int) $dungeon->wave_monsters_base + intdiv(max(0, $wave - 1), $step),
        );

        return max(1, $count + (int) $dungeon->wave_monsters_per_extra_player * max(0, $participants - 1));
    }

    public function isBossWave(Dungeon $dungeon, int $wave): bool
    {
        return (int) $dungeon->boss_every > 0 && $wave % (int) $dungeon->boss_every === 0;
    }

    public function isCheckpoint(Dungeon $dungeon, int $wave): bool
    {
        return (int) $dungeon->checkpoint_every > 0 && $wave % (int) $dungeon->checkpoint_every === 0;
    }

    public function waveGold(Dungeon $dungeon, int $wave): int
    {
        return (int) round((int) $dungeon->wave_gold_base * $this->power($dungeon, $wave));
    }

    /** Клетки арены, где спавнятся мобы: все локации данжа, кроме центра. */
    public function arenaCells(Dungeon $dungeon): Collection
    {
        return Location::query()
            ->with('monsters')
            ->where('dungeon_id', $dungeon->id)
            ->when($dungeon->first_location_id !== null, fn ($query) => $query->whereKeyNot($dungeon->first_location_id))
            ->orderBy('id')
            ->get();
    }

    public function spawnWave(Dungeon $dungeon, int $monsterSessionId, int $wave, int $participants): void
    {
        $cells = $this->arenaCells($dungeon)->shuffle()->values();
        if ($cells->isEmpty()) {
            return;
        }

        $pool = DungeonWavePool::query()->with('monster')->where('dungeon_id', $dungeon->id)->forWave($wave)->get();
        $regular = $pool->where('is_boss', false)->values();
        $bosses = $pool->where('is_boss', true)->values();
        $boss = $this->isBossWave($dungeon, $wave) ? $this->pickWeighted($bosses) : null;

        $count = $boss !== null
            ? 2 + (int) $dungeon->wave_monsters_per_extra_player * max(0, $participants - 1)
            : $this->monstersForWave($dungeon, $wave, $participants);

        $power = $this->power($dungeon, $wave);
        $chancePower = $this->chancePower($dungeon, $wave);
        $cellIndex = 0;

        if ($boss !== null) {
            // Стражи сделаны 50-м уровнем, а пул мобов с глубиной растёт до 67-го — без доплаты босс к 30-му этажу слабее моба.
            $bossBonus = 1 + self::BOSS_POWER_PER_WAVE * $wave;
            $this->spawn($cells[$cellIndex++ % $cells->count()], $monsterSessionId, $boss->monster, $boss->aggression,
                $power * $bossBonus, $chancePower * (1 + self::BOSS_CHANCE_PER_WAVE * $wave));
        }

        for ($i = 0; $i < $count; $i++) {
            $cell = $cells[$cellIndex++ % $cells->count()];
            $entry = $this->pickWeighted($regular);
            if ($entry !== null) {
                $this->spawn($cell, $monsterSessionId, $entry->monster, $entry->aggression, $power, $chancePower);

                continue;
            }

            // Без настроенного пула — берём мобов, привязанных к самой клетке.
            $monster = $cell->monsters->isNotEmpty() ? $cell->monsters->random() : null;
            if ($monster !== null) {
                $this->spawn($cell, $monsterSessionId, $monster, $monster->pivot->aggression ?? null, $power, $chancePower);
            }
        }
    }

    /**
     * Проверка арены при входе игрока на любую её клетку: если живых мобов похода не осталось, а волна
     * ещё не засчитана — засчитываем (накопление, рекорд, контрольная точка).
     */
    public function settleIfCleared(DungeonSession $root): void
    {
        $dungeon = $root->dungeon;
        $wave = (int) $root->current_wave;
        if ($wave < 1 || (int) $root->cleared_wave >= $wave) {
            return;
        }

        $hasAlive = MonsterOnLocation::query()
            ->where('dungeon_session_id', $root->monsterSessionId())
            ->where('active', 1)
            ->exists();
        if ($hasAlive) {
            return;
        }

        $sessions = $this->runSessions($root);
        $gold = $this->waveGold($dungeon, $wave);
        $checkpoint = $this->isCheckpoint($dungeon, $wave);
        // Награды этажа: сундуки точек (every_waves = 5/10) и редкий дроп с любого этажа (every_waves = 1, drop_chance).
        $rewards = $dungeon->checkpointRewards()->with('shareItem')->get()
            ->filter(fn (DungeonCheckpointReward $reward): bool => $reward->appliesTo($wave));

        foreach ($sessions as $session) {
            $session->cleared_wave = $wave;
            $session->pending_gold = (int) $session->pending_gold + $gold;
            $user = $session->user;

            if ($user !== null) {
                $this->recordRepository->recordWave((int) $dungeon->id, (int) $user->id, $wave, $sessions->count(), now());
            }

            if ($checkpoint && $user !== null) {
                $this->payOutGold($dungeon, $session, $user, 'chat.endless_gold_checkpoint', $wave);
            }

            if ($user !== null && $rewards->isNotEmpty()) {
                $this->grantCheckpointItems($dungeon, $user, $rewards, $wave);
            }

            $session->save();
        }
    }

    /** Следующая волна по кнопке в центре арены. Возвращает номер начатой волны. */
    public function startNextWave(DungeonSession $root, User $user): int
    {
        $dungeon = $root->dungeon;
        if ((int) $user->location_id !== (int) $dungeon->first_location_id) {
            throw new RuntimeException('Следующую волну можно начать только в центре арены.');
        }

        $this->settleIfCleared($root);
        $root->refresh();
        if ((int) $root->cleared_wave < (int) $root->current_wave) {
            throw new RuntimeException('Сначала зачистите текущую волну.');
        }

        $sessions = $this->runSessions($root);
        $next = (int) $root->current_wave + 1;
        $this->dropLeftoverLoot($dungeon, $root->monsterSessionId());
        DungeonSession::query()->whereKey($sessions->pluck('id'))->update(['current_wave' => $next]);
        $this->spawnWave($dungeon, $root->monsterSessionId(), $next, $sessions->count());

        return $next;
    }

    /**
     * Этажи Колодца — одна и та же арена: не поднятый дроп прошлого этажа не должен лежать на следующем.
     * Помечаем его просроченным — он сразу скрыт, а записи удалит штатная очистка (items:delete-expired-location).
     */
    private function dropLeftoverLoot(Dungeon $dungeon, int $monsterSessionId): void
    {
        ItemOnLocation::query()
            ->where('dungeon_session_id', $monsterSessionId)
            ->whereIn('location_id', Location::query()->where('dungeon_id', $dungeon->id)->select('id'))
            ->update(['expires_at' => now()->subSecond()]);
    }

    /** Выход между волнами: накопление зачисляется. Посреди волны накопление сгорает. */
    public function payOutOnExit(DungeonSession $session, User $user): void
    {
        $session->loadMissing('dungeon');
        if ((int) $session->cleared_wave < (int) $session->current_wave) {
            return;
        }

        $this->payOutGold($session->dungeon, $session, $user, 'chat.endless_gold_exit', (int) $session->cleared_wave);
        $session->save();
    }

    /** @return Collection<int, DungeonSession> */
    private function runSessions(DungeonSession $root): Collection
    {
        $query = DungeonSession::query()->with('user')->lockForUpdate();
        $sessions = $root->dungeon_run_id !== null
            ? $query->where('dungeon_run_id', $root->dungeon_run_id)->get()
            : $query->where(fn ($q) => $q->whereKey($root->monsterSessionId())->orWhere('primary_session_id', $root->monsterSessionId()))->get();

        return $sessions->isNotEmpty() ? $sessions : collect([$root->loadMissing('user')]);
    }

    private function payOutGold(Dungeon $dungeon, DungeonSession $session, User $user, string $messageKey, int $wave): void
    {
        $gold = (int) $session->pending_gold;
        if ($gold <= 0) {
            return;
        }

        $this->rewardService->creditGold($user, $gold);
        $session->pending_gold = 0;
        $this->notify($user, new LocalizedChatMessage($messageKey, [
            'dungeon' => LocalizedChatMessage::contentName($dungeon),
            'wave' => $wave,
            'gold' => number_format($gold, 0, ',', ' '),
        ]));
    }

    /** @param Collection<int, DungeonCheckpointReward> $rewards */
    private function grantCheckpointItems(Dungeon $dungeon, User $user, Collection $rewards, int $wave): void
    {
        foreach ($rewards as $reward) {
            if ($reward->shareItem === null || (mt_rand(0, 100000) / 1000) > $reward->drop_chance) {
                continue;
            }

            $amount = max(1, (int) $reward->amount);
            $this->backpackService->addItemByShareItem($user, $reward->shareItem, $amount);
            $this->notify($user, new LocalizedChatMessage('chat.endless_item', [
                'dungeon' => LocalizedChatMessage::contentName($dungeon),
                'wave' => $wave,
                'item_id' => $reward->share_item_id,
                'amount' => $amount,
            ]));
        }
    }

    private function notify(User $user, LocalizedChatMessage $message): void
    {
        DB::afterCommit(fn () => $this->chatService->sendSystemToUser($user, $message));
    }

    private function spawn(Location $cell, int $monsterSessionId, Monster $monster, ?int $aggression, float $power, float $chancePower): void
    {
        $hp = max(1, (int) round((int) $monster->hp * $power));

        MonsterOnLocation::query()->create([
            'location_id' => $cell->id,
            'dungeon_session_id' => $monsterSessionId,
            'monster_id' => $monster->id,
            'hp_now' => $hp,
            'hp_max' => $hp,
            'active' => 1,
            'aggression' => $aggression,
            'power' => round($power, 3),
            'chance_power' => round($chancePower, 3),
        ]);
    }

    /** @param Collection<int, DungeonWavePool> $entries */
    private function pickWeighted(Collection $entries): ?DungeonWavePool
    {
        $total = (int) $entries->sum(fn (DungeonWavePool $entry): int => max(0, (int) $entry->weight));
        if ($total <= 0) {
            return null;
        }

        $roll = random_int(1, $total);
        foreach ($entries as $entry) {
            $roll -= max(0, (int) $entry->weight);
            if ($roll <= 0) {
                return $entry;
            }
        }

        return null;
    }
}
