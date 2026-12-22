<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Services;

use App\Modules\Share\Domain\Enums\ShareItemType;

/**
 * Правила вплавления камней стихий: потолки, шанс и цены.
 * Шанс 100%, пока значение до вставки меньше половины потолка; дальше равными шагами до 40% на последнем камне.
 * У доспеха значением считается сумма всех стихий части.
 */
final class ElementInfusionRules
{
    public const STEP = 5;

    public const WEAPON_CAP = 150;

    public const ARMOR_CAP = 60;

    private const MIN_CHANCE = 40;

    /**
     * Золото за попытку: база + за каждую набранную единицу. Камни выпадают с 50+ уровня, поэтому цены
     * под экономику ТИР3: оружие до 150 в среднем ~6 млн (≈39 попыток), часть доспеха до 60 ~1,26 млн,
     * 9 частей ~11,4 млн.
     */
    private const INFUSE_BASE_COST = 30000;

    private const INFUSE_COST_PER_POINT = 1500;

    /** Сброс заметно дешевле повторного набора: оружие 150 — 750 тыс. против ~6 млн. */
    private const RESET_COST_PER_POINT = 5000;

    public static function capFor(ShareItemType $type): int
    {
        return match (true) {
            $type === ShareItemType::WEAPON => self::WEAPON_CAP,
            in_array($type, ShareItemType::elementResistTypes(), true) => self::ARMOR_CAP,
            default => 0,
        };
    }

    public static function chance(int $current, int $cap): int
    {
        if ($cap <= 0 || $current >= $cap) {
            return 0;
        }
        $half = intdiv($cap, 2);
        if ($current < $half) {
            return 100;
        }

        return (int) round(100 - (100 - self::MIN_CHANCE) * ($current - $half + self::STEP) / ($cap - $half));
    }

    public static function infuseCost(int $current): int
    {
        return self::INFUSE_BASE_COST + $current * self::INFUSE_COST_PER_POINT;
    }

    public static function resetCost(int $total): int
    {
        return $total * self::RESET_COST_PER_POINT;
    }
}
