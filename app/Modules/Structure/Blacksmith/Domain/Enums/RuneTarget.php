<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Enums;

use App\Modules\Share\Domain\Enums\ShareItemType;

/** Куда вставляется руна. */
enum RuneTarget: string
{
    case EQUIPMENT = 'equipment';
    case BAG = 'bag';

    public function label(): string
    {
        return match ($this) {
            self::EQUIPMENT => 'Оружие и щиты',
            self::BAG => 'Сумки',
        };
    }

    /** @return list<ShareItemType> */
    public function itemTypes(): array
    {
        return match ($this) {
            self::EQUIPMENT => [ShareItemType::WEAPON, ShareItemType::SHIELD],
            self::BAG => [ShareItemType::BAG],
        };
    }

    public function accepts(ShareItemType $type): bool
    {
        return in_array($type, $this->itemTypes(), true);
    }

    /** Руна с фиксированным бонусом: без «риска», переброса и пассивок. */
    public function isFixed(): bool
    {
        return $this === self::BAG;
    }
}
