<?php

declare(strict_types=1);

namespace App\Modules\Location\Domain\Enums;

/** Как ловушка размещена в мире. */
enum TrapPlacementMode: string
{
    /** На конкретных переходах (локация + направление), срабатывает при выходе. */
    case POINTS = 'points';

    /** На всей карте или списке локаций: при входе в локацию срабатывает с шансом. */
    case CHANCE = 'chance';

    /** Блуждающие очаги: планировщик периодически выбирает N локаций зоны, ловушка действует только там. */
    case ROTATING = 'rotating';

    public function label(): string
    {
        return match ($this) {
            self::POINTS => 'На переходах (при выходе в направление)',
            self::CHANCE => 'Зона: шанс при входе в локацию',
            self::ROTATING => 'Зона: блуждающие очаги (меняются по таймеру)',
        };
    }

    public function isZone(): bool
    {
        return $this !== self::POINTS;
    }
}
