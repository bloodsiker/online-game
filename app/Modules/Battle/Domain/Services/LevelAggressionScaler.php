<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Services;

/**
 * Чем выше игрок относительно монстра, тем реже тот нападает при входе на локацию.
 * Множитель = 0,5^((разница − льгота) / полураспад), не ниже пола; шанс не падает ниже минимума.
 * Выключается game.aggression_level_scaling.enabled.
 */
final class LevelAggressionScaler
{
    public function scale(int $aggression, int $monsterLevel, int $playerLevel): float
    {
        $config = (array) config('game.aggression_level_scaling', []);

        if (! ($config['enabled'] ?? false) || $aggression <= 0) {
            return (float) $aggression;
        }

        $diff = $playerLevel - $monsterLevel;
        $grace = (float) ($config['grace_levels'] ?? 8);
        if ($diff <= $grace) {
            return (float) $aggression;
        }

        $halfLife = max(1.0, (float) ($config['half_life_levels'] ?? 20));
        $factor = max((float) ($config['floor'] ?? 0.35), 0.5 ** (($diff - $grace) / $halfLife));
        $minChance = (float) ($config['min_chance'] ?? 10);

        // Снижение не опускает шанс ниже минимума, но и не поднимает монстра, у которого агрессия и так ниже минимума.
        return min((float) $aggression, max($minChance, $aggression * $factor));
    }
}
