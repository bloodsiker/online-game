<?php

declare(strict_types=1);

namespace App\Modules\Player\Domain\Services;

/**
 * Формула таблицы опыта по уровням (единый источник правды для experiences).
 *
 * exp_diff(L) = «опыт с одного убийства типового моба своего уровня» × «сколько таких
 * убийств нужно для левелапа». Опыт с моба растёт как level^1.5 (см.
 * MonsterStatFormulas::expReward, тот же коэффициент).
 *
 * killsPerLevel(L) — три сегмента, ТОЧНО совпадающие с таблицей experiences на проде
 * (сверено 2026-12-06 по всем 100 уровням):
 *   1-20    — быстрый старт: 15 + L/3 убийств (15 → 21);
 *   21-100  — плавный экспоненциальный разгон 21 → 1870 (×~1.058 за уровень);
 *   101-200 — эндгейм-плато 1870 → 2805 (×1.5 за 100 уровней, ~0.4% за уровень):
 *             путь 100→200 ≈ 231 тыс. убийств, примерно в 7 раз дольше всего пути 1→100.
 *
 * Внимание: до 2026-12-06 здесь был другой, не применённый к БД разгон (100 → 9000 убийств
 * на 21-100). Таблица в базе всегда жила по кривой 21 → 1870 — код приведён к ней.
 *
 * experiences.exp/exp_diff и players.exp/exp_up/exp_diff — bigint: суммарный опыт к 200 lvl
 * ~4.7×10^9, переполнение не грозит.
 */
final class ExperienceCurve
{
    public const MAX_LEVEL = 200;

    private const MONSTER_EXP_COEFFICIENT = 10.0;

    // Сегмент 1: быстрый старт (1-20)
    private const EARLY_BASE = 15;

    private const EARLY_GROWTH = 3; // +1 убийство за каждые 3 уровня

    private const EARLY_END_LEVEL = 20;

    private const EARLY_END_VALUE = 21.0;

    // Сегмент 2: разгон (21-100)
    private const RAMP_END_LEVEL = 100;

    private const RAMP_END_VALUE = 1870.0;

    // Сегмент 3: эндгейм-плато (101-200)
    private const ENDGAME_END_LEVEL = 200;

    private const ENDGAME_END_VALUE = 2805.0;

    /** «Опыт за убийство типового моба своего уровня» — тот же ориентир, что и MonsterStatFormulas::expReward с множителем 1.0. */
    public static function referenceMonsterExp(int $level): int
    {
        return (int) round(self::MONSTER_EXP_COEFFICIENT * $level ** 1.5);
    }

    public static function killsPerLevel(int $level): int
    {
        if ($level <= self::EARLY_END_LEVEL) {
            return self::EARLY_BASE + intdiv($level, self::EARLY_GROWTH);
        }

        if ($level <= self::RAMP_END_LEVEL) {
            return (int) round(self::interpolateExponential(
                $level, self::EARLY_END_LEVEL, self::RAMP_END_LEVEL, self::EARLY_END_VALUE, self::RAMP_END_VALUE
            ));
        }

        // За пределами 200 формула продолжает плато тем же темпом — калибровать заново при новом потолке.
        return (int) round(self::interpolateExponential(
            $level, self::RAMP_END_LEVEL, self::ENDGAME_END_LEVEL, self::RAMP_END_VALUE, self::ENDGAME_END_VALUE
        ));
    }

    /** Плавная экспоненциальная интерполяция между двумя опорными точками (уровень → значение). */
    private static function interpolateExponential(int $level, int $fromLevel, int $toLevel, float $fromValue, float $toValue): float
    {
        $t = ($level - $fromLevel) / ($toLevel - $fromLevel);

        return $fromValue * ($toValue / $fromValue) ** $t;
    }

    /** Сколько опыта нужно НАБРАТЬ на этом уровне, чтобы перейти на следующий. */
    public static function expDiff(int $level): int
    {
        return self::referenceMonsterExp($level) * self::killsPerLevel($level);
    }

    /**
     * Таблица уровень→[exp, exp_diff] как в experiences.exp/exp_diff:
     * exp — суммарный опыт, накопленный к ДОСТИЖЕНИЮ уровня (0 на 1 уровне),
     * exp_diff — требование для перехода с этого уровня на следующий.
     *
     * @return array<int, array{exp: int, exp_diff: int}>
     */
    public static function table(int $maxLevel): array
    {
        $rows = [];
        $cumulative = 0;

        for ($level = 1; $level <= $maxLevel; $level++) {
            $diff = self::expDiff($level);
            $rows[$level] = ['exp' => $cumulative, 'exp_diff' => $diff];
            $cumulative += $diff;
        }

        return $rows;
    }
}
