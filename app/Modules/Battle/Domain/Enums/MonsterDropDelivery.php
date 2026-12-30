<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Enums;

/**
 * Куда попал выпавший с монстра предмет.
 */
enum MonsterDropDelivery: string
{
    case GROUND = 'ground';
    case BACKPACK = 'backpack';
    case AUTO_LOOT = 'auto_loot';
    case CLAN_WAREHOUSE = 'clan_warehouse';

    public function label(): string
    {
        return match ($this) {
            self::GROUND => 'На земле',
            self::BACKPACK => 'В рюкзак',
            self::AUTO_LOOT => 'Автолут',
            self::CLAN_WAREHOUSE => 'Склад клана',
        };
    }
}
