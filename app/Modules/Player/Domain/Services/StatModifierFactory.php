<?php

declare(strict_types=1);

namespace App\Modules\Player\Domain\Services;

use App\Modules\Player\Domain\DTO\StatModifier;
use App\Modules\Share\Domain\Enums\ShareItemStatType;

/**
 * Перевод записей статов (предметы, камни, руны, эффекты) в StatModifier.
 * Общая логика источников модификаторов — без обращений к БД.
 */
final class StatModifierFactory
{
    private const DAMAGE_STATS = ['left_min_dmg', 'left_max_dmg', 'right_min_dmg', 'right_max_dmg'];

    /** Стат предмета → ключ листа статов; null — стат не влияет на лист. */
    public static function mapStatType(ShareItemStatType $statType): ?string
    {
        return match ($statType) {
            ShareItemStatType::ARMOR => 'armor',
            ShareItemStatType::HP_MAX => 'hp_max',
            ShareItemStatType::AGILITY => 'agility',
            ShareItemStatType::INTUITION => 'intuition',
            ShareItemStatType::WISDOM => 'wisdom',
            ShareItemStatType::INTELLIGENCE => 'intelligence',
            ShareItemStatType::DODGE => 'dodge',
            ShareItemStatType::CRITICAL => 'critical',
            ShareItemStatType::MAGIC_ATTACK => 'magic_attack',
            ShareItemStatType::MAGIC_RESISTANCE => 'magic_resistance',
            ShareItemStatType::MAGIC_CRITICAL => 'magic_critical',
            ShareItemStatType::CRIT_DAMAGE => 'crit_damage',
            ShareItemStatType::MAGIC_CRIT_DAMAGE => 'magic_crit_damage',
            ShareItemStatType::ENDURANCE => 'endurance',
            ShareItemStatType::BLOCK_CHANCE => 'block_chance',
            ShareItemStatType::BLOCK_FLAT => 'block_flat',
            ShareItemStatType::BLOCK_PERCENT => 'block_percent',
            ShareItemStatType::MANA_BARRIER => 'mana_barrier',
            ShareItemStatType::ACCURACY => 'accuracy',
            ShareItemStatType::CRIT_RESIST => 'crit_resist',
            default => null,
        };
    }

    /**
     * Одна запись модификатора: {"type": "attack", "value": 2, "is_percent": true}.
     * «attack» раскрывается на все 4 стата урона.
     *
     * @param  array<string, mixed>  $entry
     * @return StatModifier[]
     */
    public static function fromEntry(array $entry, string $source): array
    {
        // Камни пишут ключ 'stat', эффекты — 'type'; принимаем оба
        $type = $entry['type'] ?? $entry['stat'] ?? null;
        $value = (float) ($entry['value'] ?? 0);
        $isPct = (bool) ($entry['is_percent'] ?? false);

        if (! $type) {
            return [];
        }

        $type = self::normalizeStatKey($type);

        if ($type === 'attack') {
            return self::allDamage($value, $isPct, $source);
        }

        return [new StatModifier($type, $value, $isPct, $source)];
    }

    /**
     * Как fromEntry(), но для камня/руны, вставленной в конкретную руку:
     * общий стат 'attack' усиливает только эту руку, а не обе сразу.
     *
     * @param  array<string, mixed>  $entry
     * @param  'left'|'right'|null  $weaponSide
     * @return StatModifier[]
     */
    public static function fromEquipmentEntry(array $entry, string $source, ?string $weaponSide): array
    {
        $type = $entry['type'] ?? $entry['stat'] ?? null;

        if (! $type) {
            return [];
        }

        if ($weaponSide !== null && self::normalizeStatKey($type) === 'attack') {
            $value = (float) ($entry['value'] ?? 0);
            $isPct = (bool) ($entry['is_percent'] ?? false);

            return [
                new StatModifier($weaponSide.'_min_dmg', $value, $isPct, $source),
                new StatModifier($weaponSide.'_max_dmg', $value, $isPct, $source),
            ];
        }

        return self::fromEntry($entry, $source);
    }

    /** @return StatModifier[] */
    public static function allDamage(float $value, bool $isPercent, string $source): array
    {
        return array_map(
            static fn (string $stat): StatModifier => new StatModifier($stat, $value, $isPercent, $source),
            self::DAMAGE_STATS,
        );
    }

    /** Старые и сокращённые ключи статов → канонические. */
    public static function normalizeStatKey(string $key): string
    {
        return match ($key) {
            'str' => 'strength',
            'int' => 'intuition',
            'agi' => 'agility',
            'mud' => 'wisdom',
            'intel' => 'intelligence',
            'defense' => 'armor',
            default => $key,
        };
    }
}
