<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\DTOs;

final readonly class DungeonWeeklyPrizeDTO
{
    public function __construct(
        public int $place,
        public int $diamond,
        public ?int $itemId,
        public ?string $itemName,
        public ?string $itemImage,
        public string $itemColor,
        public int $amount,
    ) {}
}
