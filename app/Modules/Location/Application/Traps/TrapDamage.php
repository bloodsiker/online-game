<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;

/** Урон ловушки в % от макс. HP: `damage_percent` — от, `damage_percent_max` — до (0 или меньше «от» — без разброса). */
final class TrapDamage
{
    public static function rollPercent(LocationTrap $trap, int $default): int
    {
        $min = max(0, min(100, (int) $trap->setting('damage_percent', $default)));
        $max = max(0, min(100, (int) $trap->setting('damage_percent_max', 0)));

        return $max > $min ? random_int($min, $max) : $min;
    }

    public static function amount(int $hpMax, int $percent): int
    {
        return $percent > 0 ? max(1, (int) round($hpMax * $percent / 100)) : 0;
    }

    /** Поля формы админки для урона. @return list<array<string, mixed>> */
    public static function fields(int $default): array
    {
        return [
            ['key' => 'damage_percent', 'label' => 'Урон, % от макс. HP — от', 'kind' => 'number', 'default' => $default, 'hint' => 'Может убить, если HP меньше урона.'],
            ['key' => 'damage_percent_max', 'label' => 'Урон, % от макс. HP — до', 'kind' => 'number', 'default' => 0, 'hint' => 'Каждое срабатывание берёт случайное значение в диапазоне «от–до». 0 — всегда ровно «от».'],
        ];
    }
}
