<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\DTOs;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;

final readonly class ElementPageDTO
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, array<string, mixed>>  $stones
     * @param  array<int|string, mixed>  $tooltips
     */
    public function __construct(
        public Structure $blacksmith,
        public array $items,
        public array $stones,
        public string $itemTooltipScript,
        public array $tooltips = [],
    ) {}
}
