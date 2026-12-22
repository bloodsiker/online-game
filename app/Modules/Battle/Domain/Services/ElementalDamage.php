<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Services;

/**
 * Надбавка стихии к удару от разницы «сила атаки − сопротивление цели».
 * До 150 — линейно до 25%, от 150 до 300 — от 25% до 45%, выше — 45%.
 * Считается от урона без крита: крит стихию не усиливает.
 */
final class ElementalDamage
{
    private const FIRST_STEP = 150;

    private const FIRST_PERCENT = 25.0;

    private const SECOND_STEP = 300;

    private const MAX_PERCENT = 45.0;

    public static function bonusPercent(int $difference): float
    {
        if ($difference <= 0) {
            return 0.0;
        }
        if ($difference <= self::FIRST_STEP) {
            return $difference / self::FIRST_STEP * self::FIRST_PERCENT;
        }
        if ($difference >= self::SECOND_STEP) {
            return self::MAX_PERCENT;
        }

        $share = ($difference - self::FIRST_STEP) / (self::SECOND_STEP - self::FIRST_STEP);

        return self::FIRST_PERCENT + $share * (self::MAX_PERCENT - self::FIRST_PERCENT);
    }

    public static function bonus(int $damage, int $attackPower, int $targetResist): int
    {
        if ($damage <= 0) {
            return 0;
        }

        return (int) round($damage * self::bonusPercent($attackPower - $targetResist) / 100);
    }
}
