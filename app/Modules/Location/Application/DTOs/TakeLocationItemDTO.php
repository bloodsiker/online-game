<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\DTOs;

final readonly class TakeLocationItemDTO
{
    public function __construct(
        public int $shareItemId,
        public string $image,
        public string $name,
        public int $count,
        public string $infoUrl,
        public string $actionLabel,
        public string $actionUrl,
        public ?string $lockpickingUrl = null,
        public ?string $rarityColor = null,
        public ?int $worldEventRunId = null,
        public ?int $itemId = null,
    ) {}
}
