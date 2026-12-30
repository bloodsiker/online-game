<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\DTOs;

final readonly class MonsterDropLogSummary
{
    public function __construct(
        public int $drops,
        public int $items,
        public int $bossDrops,
        public int $players,
    ) {}
}
