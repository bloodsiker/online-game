<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Player\Infrastructure\Persistence\Models\Player;

/** Боевые пассивки игрока, которые не являются статами: сокращение дебаффов и шанс пережить смертельный удар. */
class PlayerCombatPassives
{
    /**
     * Максимум среди выученных+экипированных пассивок по synthetic-ключу
     * (напр. "debuff_duration_reduction", "lethal_survive_chance") — это не
     * статы StatSheet, а боевые хуки-события, поэтому читаются напрямую
     * здесь, а не через общий пайплайн PlayerStatService::fromPassiveSkills().
     * Смотрит оба источника «Пассивных бонусов»: Source 1 (magic_skills.effects,
     * прямой JSON) и Source 2 (magic_skill_effects → effects.stat_modifiers).
     */
    private function maxValue(Player $player, string $type): float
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
    public function shortenDebuff(Player $player, int $value): int
    {
        if ($value <= 0) {
            return $value;
        }

        $reductionPercent = min(90.0, $this->maxValue($player, 'debuff_duration_reduction'));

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
        $chancePercent = $this->maxValue($player, 'lethal_survive_chance');

        return $chancePercent > 0 && random_int(1, 100) <= $chancePercent;
    }
}
