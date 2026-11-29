<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Application\DTOs;

final readonly class ShopBuyItemDTO
{
    /**
     * @param  list<array{id: int, name: string, image: string, color: string, quantity: int, availableQuantity: int, infoUrl: string}>  $requirements
     */
    public function __construct(
        public int $shopItemId,
        public int $itemId,
        public string $name,
        public string $color,
        public string $image,
        public string $typeName,
        public ?int $requiredLevel,
        public int $price,
        public int $diamond,
        public array $requirements,
        public string $infoUrl,
        public ?array $purchaseAvailability = null,
        public int $minReputationPoints = 0,
        public string $rarity = 'common',
        public int $basePrice = 0,
        public ?int $classId = null,
        public ?int $setId = null,
    ) {}
}
