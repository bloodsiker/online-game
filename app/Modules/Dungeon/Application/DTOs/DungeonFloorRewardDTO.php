<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\DTOs;

final readonly class DungeonFloorRewardDTO
{
    public function __construct(
        public string $floors,
        public string $itemName,
        public string $itemColor,
        public int $amount,
        public float $chance,
    ) {}
}
