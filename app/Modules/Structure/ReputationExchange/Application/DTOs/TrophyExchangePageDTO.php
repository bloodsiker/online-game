<?php

declare(strict_types=1);

namespace App\Modules\Structure\ReputationExchange\Application\DTOs;

final readonly class TrophyExchangePageDTO
{
    /**
     * @param  list<array{shareItemId: int, name: string, image: string, owned: int, amount: int}>  $items
     */
    public function __construct(
        public int $structureId,
        public string $reputationName,
        public int $points,
        public int $rank,
        public int $bonusPercent,
        public ?int $nextRankPoints,
        public string $rewardName,
        public int $rewardShareItemId,
        public string $rewardImage,
        public array $items,
    ) {}
}
