<?php

declare(strict_types=1);

namespace App\Modules\Location\Domain\Enums;

enum LocationVisualPreset: string
{
    case BOTTOMLESS_WELL = 'bottomless_well';
    case HOLIDAY_TREE = 'holiday_tree';
    case CITY_FOUNTAIN = 'city_fountain';

    public function label(): string
    {
        return match ($this) {
            self::BOTTOMLESS_WELL => 'Бездонный колодец',
            self::HOLIDAY_TREE => 'Новогодняя ёлка',
            self::CITY_FOUNTAIN => 'Городской фонтан',
        };
    }
}
