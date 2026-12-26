<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use Carbon\CarbonInterface;

/** Урон от DoT на монстре (яд, горение, кровотечение) по реальному времени: тики, опыт автору, сводная строка лога. */
class MonsterDotTicker
{
    public function __construct(
        private readonly MonsterLootService $loot,
        private readonly MonsterExperienceService $experience,
    ) {}

    /**
     * Фоновый тик DoT на монстре (вне хода игрока): снимает накопленные тики, а строку в лог боя
     * пишет не чаще раза в $logEverySeconds — суммой за период. Опыт получает автор эффекта.
     * Вызывать внутри транзакции, после блокировки пользователей, игроков-авторов, боя и монстра.
     *
     * @param  array<int, Player>  $sources  авторы эффектов по user_id (заблокированы вызывающим)
     * @param  array<int, float>  $xpMultipliers  множитель опыта по user_id
     * @return array{changed: bool, log: string, userId: ?int}
     */
    public function tick(
        MonsterOnLocation $locMonster,
        Battle $battle,
        CarbonInterface $now,
        int $logEverySeconds,
        array $sources,
        array $xpMultipliers,
    ): array {
        $effects = MonsterActiveEffect::query()
            ->where('location_monster_id', $locMonster->id)
            ->whereIn('type', ActiveEffectType::dotTypes())
            ->where(fn ($query) => $query->whereNull('battle_id')->orWhere('battle_id', $battle->id))
            ->with('effect')
            ->lockForUpdate()
            ->get();

        $changed = false;
        $log = '';
        $logUserId = null;

        foreach ($effects as $effect) {
            $sourceId = $effect->source_user_id !== null ? (int) $effect->source_user_id : null;
            $source = $sourceId !== null ? ($sources[$sourceId] ?? null) : null;
            [$damage, $exp] = $this->applyDue(
                $effect, $locMonster, $battle, $now, $source, $xpMultipliers[$sourceId] ?? 1.0, persistSource: true,
            );
            $effect->pending_log_damage = (int) $effect->pending_log_damage + $damage;
            $effect->pending_log_exp = (int) $effect->pending_log_exp + $exp;
            $changed = $changed || $damage > 0;

            $expired = $effect->expires_at !== null && $effect->expires_at->lte($now);
            $loggedAt = $effect->last_logged_at ?? $effect->applied_at ?? $effect->created_at ?? $now;
            // applied_at в БД — ON UPDATE CURRENT_TIMESTAMP и сдвигается при каждом save, поэтому начало окна фиксируем сразу.
            $effect->last_logged_at ??= $loggedAt;
            $logDue = $expired || $loggedAt->diffInSeconds($now) >= $logEverySeconds;

            if ($logDue && (int) $effect->pending_log_damage > 0) {
                $log .= BattleLogTranslator::format(
                    (int) $effect->pending_log_exp > 0
                        ? '<p class="color-debuff">%s <b>%s</b> (%s) наносит %s %d урона. (опыт +%d)</p>'
                        : '<p class="color-debuff">%s <b>%s</b> (%s) наносит %s %d урона.</p>',
                    $effect->type->emoji(),
                    $effect->type->label(),
                    e((string) ($source?->user?->name ?? '—')),
                    BattleLogTranslator::contentName($locMonster->monster),
                    (int) $effect->pending_log_damage,
                    (int) $effect->pending_log_exp,
                );
                $logUserId ??= $sourceId;
                $this->markLogged($effect, $now);
            }

            if ($expired) {
                $log .= BattleLogTranslator::format(
                    '<p class="color-info">%s Эффект <b>%s</b> на %s рассеялся.</p>',
                    $effect->type->emoji(),
                    $effect->type->label(),
                    BattleLogTranslator::contentName($locMonster->monster),
                );
                $logUserId ??= $sourceId;
                $effect->delete();
                $changed = true;
            } elseif ($effect->isDirty()) {
                $effect->save();
            }
        }

        return ['changed' => $changed, 'log' => $log, 'userId' => $logUserId];
    }

    /**
     * Снимает с монстра все целые тики DoT, накопившиеся с last_tick_at (не позже истечения эффекта).
     * Неполный тик переносится: last_tick_at сдвигается ровно на снятые тики. Эффект не сохраняет.
     *
     * @return array{0: int, 1: int} [урон, опыт автору]
     */
    public function applyDue(
        MonsterActiveEffect $effect,
        MonsterOnLocation $locMonster,
        Battle $battle,
        CarbonInterface $now,
        ?Player $actor,
        float $xpMultiplier,
        bool $persistSource = false,
    ): array {
        $lastTickAt = $effect->last_tick_at ?? $effect->applied_at ?? $effect->created_at ?? $now;
        $tickUntil = $effect->expires_at !== null && $effect->expires_at->lt($now) ? $effect->expires_at : $now;
        $tickSeconds = max(1, (int) ($effect->effect?->tick_interval ?: 1));
        $dueTicks = intdiv(max(0, (int) $lastTickAt->diffInSeconds($tickUntil)), $tickSeconds);
        if ($dueTicks <= 0) {
            return [0, 0];
        }

        $damage = (int) $effect->current_value * $dueTicks;
        // DoT доводит монстра максимум до 1 HP: опыт даём только за реально снятые HP.
        $dealt = min(max(0, $locMonster->hp_now - 1), $damage);
        $exp = $this->awardDotExperience($effect, $locMonster, $dealt, $actor, $xpMultiplier, $persistSource);
        // DoT доводит монстра до 1 HP — добивание всегда за игроком.
        $this->loot->damage($locMonster, $damage, $effect->source_user_id, $battle->id, minimumHp: 1);
        $effect->last_tick_at = $lastTickAt->copy()->addSeconds($dueTicks * $tickSeconds);
        $effect->stacks = max(0, (int) $effect->stacks - $dueTicks);

        return [$damage, $exp];
    }

    public function markLogged(MonsterActiveEffect $effect, CarbonInterface $now): void
    {
        $effect->pending_log_damage = 0;
        $effect->pending_log_exp = 0;
        $effect->last_logged_at = $now;
    }

    /**
     * Опыт тому, кто наложил DoT (его же урон пишется в battle_monster_damage), по той же формуле, что за удар.
     * Без актёра раунда (старые вызовы/тесты) или без источника опыт не начисляется.
     */
    private function awardDotExperience(
        MonsterActiveEffect $effect,
        MonsterOnLocation $locMonster,
        int $dealt,
        ?Player $actor,
        float $xpMultiplier,
        bool $persistSource = false,
    ): int {
        if ($dealt <= 0 || $actor === null || $effect->source_user_id === null) {
            return 0;
        }

        $source = (int) $effect->source_user_id === (int) $actor->user_id
            ? $actor
            : Player::query()->where('user_id', $effect->source_user_id)->first();

        if ($source === null) {
            return 0;
        }

        return $this->experience->awardForDot($source, $actor, $locMonster->monster, $dealt, (int) $locMonster->hp_max, $xpMultiplier, $persistSource);
    }
}
