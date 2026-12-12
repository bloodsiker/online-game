<?php

declare(strict_types=1);

namespace App\Modules\Monster\Domain\Enums;

/** Раса (тип) монстра: основа для слабостей, иммунитетов и бонусов «против типа». null = без типа. */
enum MonsterType: string
{
    case BEAST = 'beast';
    case UNDEAD = 'undead';
    case PLANT = 'plant';
    case DEMON = 'demon';
    case ELEMENTAL = 'elemental';
    case CONSTRUCT = 'construct';
    case HUMANOID = 'humanoid';
    case DRAGON = 'dragon';
    case INSECT = 'insect';

    public function label(): string
    {
        return match ($this) {
            self::BEAST => __('Зверь'),
            self::UNDEAD => __('Нежить'),
            self::PLANT => __('Растение'),
            self::DEMON => __('Демон'),
            self::ELEMENTAL => __('Элементаль'),
            self::CONSTRUCT => __('Конструкт'),
            self::HUMANOID => __('Гуманоид'),
            self::DRAGON => __('Дракон'),
            self::INSECT => __('Насекомое'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::BEAST => '🐺',
            self::UNDEAD => '💀',
            self::PLANT => '🌿',
            self::DEMON => '😈',
            self::ELEMENTAL => '🔥',
            self::CONSTRUCT => '⚙️',
            self::HUMANOID => '🧑',
            self::DRAGON => '🐉',
            self::INSECT => '🪲',
        };
    }
}
