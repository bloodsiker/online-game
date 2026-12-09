<?php

declare(strict_types=1);

namespace App\Modules\Location\Domain\Enums;

enum LocationVisualPreset: string
{
    case BOTTOMLESS_WELL = 'bottomless_well';
    case HOLIDAY_TREE = 'holiday_tree';
    case CITY_FOUNTAIN = 'city_fountain';
    case MISTY_GATE = 'misty_gate';
    case SOUTHERN_GATE = 'southern_gate';

    public function label(): string
    {
        return match ($this) {
            self::BOTTOMLESS_WELL => 'Бездонный колодец',
            self::HOLIDAY_TREE => 'Новогодняя ёлка',
            self::CITY_FOUNTAIN => 'Городской фонтан',
            self::MISTY_GATE => 'Факелы у ворот',
            self::SOUTHERN_GATE => 'Южные ворота',
        };
    }
}
