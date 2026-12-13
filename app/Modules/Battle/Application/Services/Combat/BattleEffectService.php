<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Application\DTOs\PlayerEffectNotificationDTO;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Effect\Domain\Enums\EffectDamageScalingType;
use App\Modules\Effect\Domain\Services\DebuffImmunityService;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Domain\Services\PlayerStatService;
use App\Modules\Player\Domain\Services\PlayerTimedEffectService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use Carbon\CarbonInterface;

class BattleEffectService
{
    /** Боссы не иммунны к дебаффам, но держат их вдвое короче — см. спеку */
    private const BOSS_DEBUFF_DURATION_MULTIPLIER = 0.5;

    public function __construct(
        private readonly PlayerStatService $statService,
        private readonly PlayerTimedEffectService $timedEffectService,
        private readonly MonsterLootService $monsterLootService = new MonsterLootService,
    ) {}

    /**
     * Apply an Effect model (from player magic skill) to the monster.
     */
    public function applyEffectToMonster(
        Effect $effect,
        MonsterOnLocation $locMonster,
        Battle $battle,
        AttackResultDTO $result,
        int $durationSeconds,
        int|float|null $tickValueOverride = null,
        ?int $sourceUserId = null,
    ): void {
        $type = $effect->resolvedActiveType();

        // Дебафф без соответствующего ActiveEffectType (например, чистый
        // "минус к стату") всё равно должен пройти — иначе строка
        // MonsterActiveEffect никогда не создаётся и MonsterCombatant её не
        // увидит. Игнорируем только по-настоящему неизвестные НЕ-дебаффы.
        if ($type === null && $effect->type !== 'debuff') {
            return; // Неизвестный тип эффекта, не дебафф — игнорируем
        }

        $effectiveDuration = $type?->isTimedStatus()
            ? max(1, $durationSeconds)
            : max(0, $durationSeconds);

        if ($effect->type === 'debuff' && $locMonster->monster->is_boss) {
            $effectiveDuration = max(1, (int) round($effectiveDuration * self::BOSS_DEBUFF_DURATION_MULTIPLIER));
        }

        // Эффект принадлежит конкретному спавну моба, не бою: если игрок
        // выйдет из боя, ожог/дебафф продолжит действовать до expires_at.
        // Старые battle-bound строки намеренно не подхватываем: они относятся
        // к прежней, пошаговой модели и будут очищены как legacy-данные.
        $existing = MonsterActiveEffect::where('location_monster_id', $locMonster->id)
            ->whereNull('battle_id')
            ->when(
                $type !== null,
                fn ($query) => $query->where('type', $type),
                fn ($query) => $query->where('effect_id', $effect->id),
            )
            ->first();

        if ($existing) {
            $existing->source_user_id = $sourceUserId;
            $existing->stacks = $effectiveDuration;
            $existing->expires_at = $effectiveDuration > 0 ? now()->addSeconds($effectiveDuration) : null;
            $existing->last_tick_at = now();
            if ($tickValueOverride !== null) {
                $existing->current_value = $tickValueOverride;
            }
            $existing->save();

            return;
        }

        MonsterActiveEffect::create([
            'location_monster_id' => $locMonster->id,
            'effect_id' => $effect->id,
            'source_user_id' => $sourceUserId,
            'battle_id' => null,
            'type' => $type,
            'applied_at' => now(),
            'last_tick_at' => now(),
            'expires_at' => $effectiveDuration > 0 ? now()->addSeconds($effectiveDuration) : null,
            'stacks' => $effectiveDuration,
            'current_value' => $tickValueOverride ?? (float) $effect->value_per_tick,
        ]);
    }

    /**
     * Apply an Effect model (from player buff magic skill) to the player himself.
     */
    /**
     * Apply an Effect model to a player.
     *
     * Эффект игрока всегда живёт в реальном времени: наложенный в бою баф,
     * DoT или дебаф продолжает действовать после его завершения.
     */
    public function applyEffectToPlayer(
        Effect $effect,
        Player $player,
        ?Battle $battle,
        AttackResultDTO $result,
        int $durationSeconds,
        int|float|null $tickValueOverride = null,
    ): void {
        $type = $effect->resolvedActiveType();
        // null type = buff with stat_modifiers, no DoT/stun processing needed

        if ($type !== null && $this->immuneToDebuff($player, $type, $result)) {
            return;
        }

        // Баффы одного семейства (slug «family__grade», напр. эликсиры разных тиров)
        // не складываются: новый тир заменяет действующий.
        $familyEffectIds = $type === null && str_contains((string) $effect->slug, '__')
            ? Effect::query()->where('slug', 'like', strtok((string) $effect->slug, '_').'%')
                ->pluck('slug', 'id')
                ->filter(fn (string $slug): bool => explode('__', $slug)[0] === explode('__', (string) $effect->slug)[0])
                ->keys()
                ->all()
            : [$effect->id];

        $existing = PlayerActiveEffect::where('player_id', $player->id)
            ->whereNull('battle_id')
            ->when(
                $type !== null,
                fn ($query) => $query->where('type', $type),
                fn ($query) => $query->whereIn('effect_id', $familyEffectIds),
            )
            ->first();

        $effectiveDuration = $type?->isTimedStatus()
            ? max(1, $durationSeconds)
            : max(0, $durationSeconds);

        if ($effect->type === 'debuff') {
            $effectiveDuration = $this->shortenByDebuffResistPassive($player, $effectiveDuration);
        }

        $expiresAt = match (true) {
            $effectiveDuration > 0 => now()->addSeconds($effectiveDuration),
            default => null,
        };

        // Percentage healing is a total budget over the real-time duration.
        // Snapshot max HP at cast time, keeping fractional HP between ticks.
        if ($type?->isHoT() && $tickValueOverride === null
            && $effect->resolvedDamageScalingType() === EffectDamageScalingType::TARGET_MAX_HP) {
            $ticks = max(1, intdiv($effectiveDuration, max(1, (int) $effect->tick_interval)));
            $tickValueOverride = $this->statService->resolve($player)->getHpMax()
                * max(0, (float) $effect->value_per_tick) / 100 / $ticks;
        }
        $stacks = 0;

        if ($existing) {
            $existing->effect_id = $effect->id;
            $existing->type = $type;
            $existing->applied_at = now();
            $existing->expires_at = $expiresAt;
            $existing->last_tick_at = now();
            $existing->stacks = $stacks;
            $existing->current_value = $tickValueOverride ?? (float) $effect->value_per_tick;
            $existing->tick_remainder = 0;
            $existing->save();
            $activeEffect = $existing;
        } else {
            $activeEffect = PlayerActiveEffect::create([
                'player_id' => $player->id,
                'effect_id' => $effect->id,
                'battle_id' => null,
                'type' => $type,
                'applied_at' => now(),
                'last_tick_at' => now(),
                'expires_at' => $expiresAt,
                'stacks' => $stacks,
                'current_value' => $tickValueOverride ?? (float) $effect->value_per_tick,
                'tick_remainder' => 0,
            ]);
        }

        $this->statService->invalidate($player);
        $this->notifyPlayerFrame($result, $activeEffect, $effectiveDuration, $effect);
    }

    /**
     * Apply a custom effect (from boss skill JSON config) to the player.
     */
    /** Максимум HP игрока с учётом всех бонусов — для эффектов «процент от здоровья». */
    public function playerMaxHp(Player $player): float
    {
        return (float) $this->statService->resolve($player)->getHpMax();
    }

    public function applyCustomEffectToPlayer(
        ActiveEffectType $type,
        float $value,
        int $durationOrTicks,
        Player $player,
        Battle $battle,
        AttackResultDTO $result
    ): void {
        if ($this->immuneToDebuff($player, $type, $result)) {
            return;
        }

        $isTimedDoT = $type->isDoT();
        $isTimedControl = $type->isTimedStatus();
        $isPersistentTimedEffect = $isTimedDoT || $isTimedControl;
        $tickSeconds = max(1, (int) config('game.player_heartbeat_seconds', 10));

        // Механики боссов на игрока — всегда враждебные, тот же софткап от
        // «Стойкости духа», что и у обычных дебаффов заклинаний/атак.
        $durationOrTicks = $this->shortenByDebuffResistPassive($player, $durationOrTicks);

        $expiresAt = match (true) {
            $isTimedControl => now()->addSeconds(max(1, $durationOrTicks)),
            $isTimedDoT => now()->addSeconds(max(1, $durationOrTicks) * $tickSeconds),
            default => null,
        };

        $existing = PlayerActiveEffect::where('player_id', $player->id)
            ->where('type', $type)
            ->when(! $isPersistentTimedEffect, fn ($query) => $query->where('battle_id', $battle->id))
            ->first();

        if ($existing) {
            if ($isPersistentTimedEffect) {
                $existing->battle_id = null;
            }
            $existing->stacks = $isTimedControl
                ? 0
                : ($isTimedDoT ? $durationOrTicks : max($existing->stacks, $durationOrTicks));
            $existing->last_tick_at = now();
            $existing->expires_at = $expiresAt;
            $existing->tick_remainder = 0;
            $existing->save();
            $activeEffect = $existing;
        } else {
            $activeEffect = PlayerActiveEffect::create([
                'player_id' => $player->id,
                'battle_id' => $isPersistentTimedEffect ? null : $battle->id,
                'type' => $type,
                'applied_at' => now(),
                'last_tick_at' => now(),
                'expires_at' => $expiresAt,
                'stacks' => $isTimedControl ? 0 : $durationOrTicks,
                'current_value' => $value,
                'tick_remainder' => 0,
            ]);
        }

        $this->statService->invalidate($player);

        $displayDuration = match (true) {
            $isTimedControl => max(1, $durationOrTicks),
            $isTimedDoT => max(1, $durationOrTicks) * $tickSeconds,
            default => 0,
        };
        $this->notifyPlayerFrame($result, $activeEffect, $displayDuration);

        $durationText = $isTimedControl
            ? BattleLogTranslator::format('%d сек.', max(1, $durationOrTicks))
            : BattleLogTranslator::format('%d тиков', $durationOrTicks);

        $result->log(BattleLogTranslator::format(
            '<p class="color-debuff">%s На вас наложен эффект: <b>%s</b> (%s)</p>',
            $type->emoji(),
            $type->label(),
            $durationText,
        ));
    }

    private function notifyPlayerFrame(
        AttackResultDTO $result,
        PlayerActiveEffect $activeEffect,
        int $durationSeconds,
        ?Effect $definition = null,
    ): void {
        if ($durationSeconds <= 0) {
            return;
        }

        $definition ??= $activeEffect->effect;
        $type = $activeEffect->type;
        $isCurse = $type?->isDoT() || $type?->isControl() || $type?->isRestriction() || $definition?->type === 'debuff';

        $result->notifyPlayerEffect(new PlayerEffectNotificationDTO(
            id: ($definition?->slug ?? 'effect').'_'.$activeEffect->id,
            name: $definition?->name ?? __($type?->label() ?? 'Эффект'),
            duration: $durationSeconds,
            isCurse: $isCurse,
            image: $definition?->image,
            description: $definition?->description,
        ));
    }

    /**
     * Apply a custom effect (например, пассивка «Оглушение» от руны) к монстру.
     */
    public function applyCustomEffectToMonster(
        ActiveEffectType $type,
        float $value,
        int $durationSeconds,
        MonsterOnLocation $locMonster,
        Battle $battle,
        AttackResultDTO $result
    ): void {
        $isTimedControl = $type->isControl();
        $expiresAt = $isTimedControl
            ? now()->addSeconds(max(1, $durationSeconds))
            : null;

        $existing = MonsterActiveEffect::where('location_monster_id', $locMonster->id)
            ->where('type', $type)
            ->first();

        if ($existing) {
            if ($isTimedControl) {
                $existing->battle_id = null;
            }
            $existing->stacks = $isTimedControl ? 0 : max($existing->stacks, $durationSeconds);
            $existing->last_tick_at = now();
            $existing->expires_at = $expiresAt;
            $existing->save();

            return;
        }

        MonsterActiveEffect::create([
            'location_monster_id' => $locMonster->id,
            'battle_id' => $isTimedControl ? null : $battle->id,
            'type' => $type,
            'applied_at' => now(),
            'last_tick_at' => now(),
            'expires_at' => $expiresAt,
            'stacks' => $isTimedControl ? 0 : $durationSeconds,
            'current_value' => $value,
        ]);

        $durationText = $isTimedControl
            ? BattleLogTranslator::format('%d сек.', max(1, $durationSeconds))
            : BattleLogTranslator::format('%d ход(а)', $durationSeconds);

        $result->log(BattleLogTranslator::format(
            '<p class="color-debuff">%s %s получает эффект: <b>%s</b> (%s)</p>',
            $type->emoji(),
            BattleLogTranslator::contentName($locMonster->monster),
            $type->label(),
            $durationText,
        ));
    }

    /**
     * Process active effects on the player this round.
     * Returns true if the player is stunned and should skip their attack.
     */
    public function processPlayerEffects(Player $player, Battle $battle, AttackResultDTO $result): bool
    {
        $now = now();
        $tickResult = $this->timedEffectService->process($player, $now, hpMax: $this->statService->resolve($player)->getHpMax());
        foreach ($tickResult->effects as $processedEffect) {
            if (($processedEffect['healing'] ?? 0) > 0) {
                $result->log(BattleLogTranslator::format(
                    '<p class="color-buff">%s <b>Регенерация</b> восстанавливает %d HP!</p>',
                    $processedEffect['emoji'],
                    $processedEffect['healing'],
                ));

                continue;
            }
            $result->log(BattleLogTranslator::format(
                '<p class="color-debuff">%s <b>%s</b> наносит вам %d урона!</p>',
                $processedEffect['emoji'],
                $processedEffect['label'],
                $processedEffect['damage'],
            ));
        }

        if ($tickResult->effectsChanged) {
            $this->statService->invalidate($player);
        }

        $effects = PlayerActiveEffect::where('player_id', $player->id)->get();

        $isStunned = false;
        $statsChanged = false;

        foreach ($effects as $effect) {
            $this->upgradeLegacyControlExpiration($effect, $now);

            if ($effect->expires_at !== null && $effect->expires_at->lte($now) && ! $effect->isDoT()) {
                if ($effect->isControl() || $effect->isRestriction()) {
                    $result->log(BattleLogTranslator::format(
                        '<p class="color-info">%s Эффект <b>%s</b> рассеялся.</p>',
                        $effect->type->emoji(),
                        $effect->type->label(),
                    ));
                }
                $statsChanged = $statsChanged || $effect->effect_id !== null;
                $effect->delete();

                continue;
            }

            if ($effect->isControl()) {
                $isStunned = true;
                $remainingSeconds = max(1, (int) $now->diffInSeconds($effect->expires_at, false));
                $result->log(BattleLogTranslator::format(
                    '<p class="color-debuff">%s Вы под эффектом <b>%s</b> и не можете атаковать! (осталось %d сек.)</p>',
                    $effect->type->emoji(),
                    $effect->type->label(),
                    $remainingSeconds,
                ));

                continue;
            }

        }

        if ($statsChanged) {
            $this->statService->invalidate($player);
        }

        return $isStunned;
    }

    /**
     * Process active effects on the monster this round.
     * Returns true if the monster is stunned and should skip its attack.
     */
    public function processMonsterEffects(
        MonsterOnLocation $locMonster,
        Battle $battle,
        AttackResultDTO $result,
        ?Player $actor = null,
        float $xpMultiplier = 1.0,
    ): bool {
        $now = now();
        $effects = MonsterActiveEffect::where('location_monster_id', $locMonster->id)
            // Постоянные магические эффекты моба + старые пошаговые эффекты
            // именно текущего боя (например, оглушение от руны).
            ->where(fn ($query) => $query
                ->whereNull('battle_id')
                ->orWhere('battle_id', $battle->id))
            ->with('effect')
            ->lockForUpdate()
            ->get();

        $isStunned = false;

        foreach ($effects as $effect) {
            $this->upgradeLegacyControlExpiration($effect, $now);

            // DoT сначала обязан забрать все тики, накопившиеся до момента
            // истечения; остальные эффекты можно снять сразу.
            if ($effect->expires_at !== null && $effect->expires_at->lte($now) && ! $effect->isDoT()) {
                $result->log(BattleLogTranslator::format(
                    '<p class="color-info">✨ Эффект <b>%s</b> на %s рассеялся.</p>',
                    $effect->effect ? BattleLogTranslator::contentName($effect->effect) : 'заклинания',
                    BattleLogTranslator::contentName($locMonster->monster),
                ));
                $effect->delete();

                continue;
            }

            if ($effect->isControl()) {
                $isStunned = true;
                $remainingSeconds = max(1, (int) $now->diffInSeconds($effect->expires_at, false));
                $result->log(BattleLogTranslator::format(
                    '<p class="color-debuff">%s %s под эффектом <b>%s</b> и не может атаковать! (осталось %d сек.)</p>',
                    $effect->type->emoji(),
                    BattleLogTranslator::contentName($locMonster->monster),
                    $effect->type->label(),
                    $remainingSeconds,
                ));

                continue;
            }

            // Чистый стат-дебафф действует до expires_at. Его модификаторы
            // читает MonsterCombatantFactory; действие не зависит от числа
            // нажатых в бою кнопок.
            if ($effect->type === null) {
                continue;
            }

            if ($effect->isDoT()) {
                [$tickDamage, $tickExp] = $this->applyDueDotTicks($effect, $locMonster, $battle, $now, $actor, $xpMultiplier);
                // Урон, снятый фоновым тикером после последней строки лога, показываем вместе с текущим.
                $damage = $tickDamage + (int) $effect->pending_log_damage;
                $exp = $tickExp + (int) $effect->pending_log_exp;

                if ($damage > 0) {
                    // «Ваше заклинание» и «ваш опыт» — только автору DoT; остальным участникам боя строка нейтральная.
                    $isOwnEffect = $actor === null || $effect->source_user_id === null || (int) $effect->source_user_id === (int) $actor->user_id;
                    $result->log(match (true) {
                        ! $isOwnEffect => BattleLogTranslator::format(
                            '<p class="color-debuff">%s <b>%s</b> от заклинания союзника наносит %s %d урона!</p>',
                            $effect->type->emoji(),
                            $effect->type->label(),
                            BattleLogTranslator::contentName($locMonster->monster),
                            $damage,
                        ),
                        $exp > 0 => BattleLogTranslator::format(
                            '<p class="color-debuff">%s <b>%s</b> от вашего заклинания наносит %s %d урона! (ваш опыт +%d)</p>',
                            $effect->type->emoji(),
                            $effect->type->label(),
                            BattleLogTranslator::contentName($locMonster->monster),
                            $damage,
                            $exp,
                        ),
                        default => BattleLogTranslator::format(
                            '<p class="color-debuff">%s <b>%s</b> от вашего заклинания наносит %s %d урона!</p>',
                            $effect->type->emoji(),
                            $effect->type->label(),
                            BattleLogTranslator::contentName($locMonster->monster),
                            $damage,
                        ),
                    });
                    $this->markDotLogged($effect, $now);
                }

                if ($effect->expires_at !== null && $effect->expires_at->lte($now)) {
                    $result->log(BattleLogTranslator::format(
                        '<p class="color-info">%s Эффект <b>%s</b> на %s рассеялся.</p>',
                        $effect->type->emoji(),
                        $effect->type->label(),
                        BattleLogTranslator::contentName($locMonster->monster),
                    ));
                    $effect->delete();
                } elseif ($effect->isDirty()) {
                    $effect->save();
                }
            }
        }

        return $isStunned;
    }

    /**
     * Фоновый тик DoT на монстре (вне хода игрока): снимает накопленные тики, а строку в лог боя
     * пишет не чаще раза в $logEverySeconds — суммой за период. Опыт получает автор эффекта.
     * Вызывать внутри транзакции, после блокировки пользователей, игроков-авторов, боя и монстра.
     *
     * @param  array<int, Player>  $sources  авторы эффектов по user_id (заблокированы вызывающим)
     * @param  array<int, float>  $xpMultipliers  множитель опыта по user_id
     * @return array{changed: bool, log: string, userId: ?int}
     */
    public function tickMonsterDots(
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
            [$damage, $exp] = $this->applyDueDotTicks(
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
                $this->markDotLogged($effect, $now);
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
    private function applyDueDotTicks(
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
        $this->monsterLootService->damage($locMonster, $damage, $effect->source_user_id, $battle->id, minimumHp: 1);
        $effect->last_tick_at = $lastTickAt->copy()->addSeconds($dueTicks * $tickSeconds);
        $effect->stacks = max(0, (int) $effect->stacks - $dueTicks);

        return [$damage, $exp];
    }

    private function markDotLogged(MonsterActiveEffect $effect, CarbonInterface $now): void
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

        return app(MonsterExperienceService::class)->awardForDot($source, $actor, $locMonster->monster, $dealt, (int) $locMonster->hp_max, $xpMultiplier, $persistSource);
    }

    /**
     * Old battle-bound control rows stored their duration in stacks. Convert
     * them lazily so an in-progress fight survives deployment of timed control.
     */
    private function upgradeLegacyControlExpiration(
        PlayerActiveEffect|MonsterActiveEffect $effect,
        CarbonInterface $now,
    ): void {
        if (! $effect->isControl() || $effect->expires_at !== null) {
            return;
        }

        $startedAt = $effect->applied_at ?? $effect->created_at ?? $now;
        $effect->expires_at = $startedAt->copy()->addSeconds(max(1, (int) $effect->stacks));
        $effect->battle_id = null;
        $effect->save();
    }

    /**
     * Remove all active effects tied to this battle.
     * Use for forced cleanup (e.g. dungeon exit).
     */
    public function cleanupBattleEffects(Battle $battle): void
    {
        $playerIds = PlayerActiveEffect::where('battle_id', $battle->id)
            ->distinct()
            ->pluck('player_id');

        MonsterActiveEffect::where('battle_id', $battle->id)->delete();
        PlayerActiveEffect::where('battle_id', $battle->id)->delete();

        foreach ($playerIds as $playerId) {
            $this->statService->invalidate((int) $playerId);
        }
    }

    /**
     * Максимум среди выученных+экипированных пассивок по synthetic-ключу
     * (напр. "debuff_duration_reduction", "lethal_survive_chance") — это не
     * статы StatSheet, а боевые хуки-события, поэтому читаются напрямую
     * здесь, а не через общий пайплайн PlayerStatService::fromPassiveSkills().
     * Смотрит оба источника «Пассивных бонусов»: Source 1 (magic_skills.effects,
     * прямой JSON) и Source 2 (magic_skill_effects → effects.stat_modifiers).
     */
    private function maxPassiveBonusValue(Player $player, string $type): float
    {
        $max = 0.0;
        foreach ($player->magicSkills as $skill) {
            if (! $skill->is_passive || ! $skill->pivot->is_equipped) {
                continue;
            }

            foreach ($skill->effects ?? [] as $entry) {
                if (($entry['type'] ?? null) === $type) {
                    $max = max($max, (float) ($entry['value'] ?? 0));
                }
            }

            foreach ($skill->skillEffects as $effect) {
                foreach ($effect->stat_modifiers ?? [] as $entry) {
                    if (($entry['type'] ?? null) === $type) {
                        $max = max($max, (float) ($entry['value'] ?? 0));
                    }
                }
            }
        }

        return $max;
    }

    /**
     * Сокращает длительность/число тиков входящего дебаффа на % от пассивки
     * «Стойкость духа». Кап 90% — полный иммунитет к дебаффам не даём ни
     * одному рангу.
     */
    private function shortenByDebuffResistPassive(Player $player, int $value): int
    {
        if ($value <= 0) {
            return $value;
        }

        $reductionPercent = min(90.0, $this->maxPassiveBonusValue($player, 'debuff_duration_reduction'));

        return $reductionPercent > 0
            ? max(1, (int) round($value * (1 - $reductionPercent / 100)))
            : $value;
    }

    /**
     * «Инстинкт выживания» — чистый шанс на КАЖДЫЙ летальный удар, не «раз
     * за бой»: раскатывается заново каждый раз, когда hp_now уходит в ноль.
     */
    public function rollLethalSurvival(Player $player): bool
    {
        $chancePercent = $this->maxPassiveBonusValue($player, 'lethal_survive_chance');

        return $chancePercent > 0 && random_int(1, 100) <= $chancePercent;
    }

    /** Иммунитет от противоядия блокирует повторное наложение яда, кровотечения, горения или паралича. */
    private function immuneToDebuff(Player $player, ActiveEffectType $type, AttackResultDTO $result): bool
    {
        if (! ($type->isDoT() || $type === ActiveEffectType::PARALYSIS)) {
            return false;
        }

        if (! app(DebuffImmunityService::class)->isImmune((int) $player->id, $type)) {
            return false;
        }

        $result->log(BattleLogTranslator::format(
            '<p class="color-buff">🛡️ Иммунитет: эффект <b>%s</b> не подействовал.</p>',
            $type->label(),
        ));

        return true;
    }
}
