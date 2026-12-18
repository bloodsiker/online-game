<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\DTOs;

final readonly class ItemInfoPageDTO
{
    /**
     * @param  list<array{title: string, value: string}>  $stats
     * @param  array{skillName: string, level: int}|null  $gatheringRequirement
     * @param  list<array{label: string, value: int, met: bool}>  $requirements
     * @param  list<array{title: string, value: string}>  $gems
     * @param  list<array{title: string, value: string}>  $runes
     * @param  list<array{profession: string, level: int, resultName: string, resultUrl: string}>  $craftUsages
     * @param  array{profession: string, level: int, resultName: string, resultColor: string, resultUrl: string, ingredients: list<array{name: string, color: string, url: string, count: int}>}|null  $recipeCraft
     * @param  array{label: string, name: string, url: string}|null  $bookSpell  что учит гримуар
     */
    public function __construct(
        public int $itemId,
        public int $shareItemId,
        public string $name,
        public string $color,
        public ?string $image,
        public string $typeName,
        public int $price,
        public ?string $description,
        public bool $noGive,
        public bool $noWeight,
        public bool $noSell,
        public ?string $gateLocations,
        public array $stats,
        public ?array $gatheringRequirement,
        public array $requirements,
        public string $handOverUrl,
        public string $dropUrl,
        public string $sameItemsUrl,
        public string $backpackUrl,
        public array $gems = [],
        public array $runes = [],
        public array $craftUsages = [],
        public ?array $recipeCraft = null,
        public ?array $bookSpell = null,
        public array $socketIndicators = [],
        public array $runeIndicators = [],
        public int $count = 1,
    ) {}
}
