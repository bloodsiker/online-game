<?php

declare(strict_types=1);

namespace App\Modules\Share\Domain\Enums;

/** Стихия атаки и защиты: оружие и монстр несут одну атакующую, доспехи — сопротивления. */
enum Element: string
{
    case FIRE = 'fire';
    case WATER = 'water';
    case EARTH = 'earth';
    case AIR = 'air';
    case DARK = 'dark';
    case LIGHT = 'light';

    public function label(): string
    {
        return match ($this) {
            self::FIRE => __('Огонь'),
            self::WATER => __('Вода'),
            self::EARTH => __('Земля'),
            self::AIR => __('Воздух'),
            self::DARK => __('Тьма'),
            self::LIGHT => __('Свет'),
        };
    }

    /** Творительный падеж для лога: «+12 урона огнём». */
    public function damageLabel(): string
    {
        return match ($this) {
            self::FIRE => __('огнём'),
            self::WATER => __('водой'),
            self::EARTH => __('землёй'),
            self::AIR => __('воздухом'),
            self::DARK => __('тьмой'),
            self::LIGHT => __('светом'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::FIRE => '#D2491E',
            self::WATER => '#2A7FD4',
            self::EARTH => '#8A6A2E',
            self::AIR => '#4FA89A',
            self::DARK => '#6B3FA0',
            self::LIGHT => '#9C7A00',
        };
    }
}
