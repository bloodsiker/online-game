<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\DTOs;

/** Рейтинг бесконечного данжа на странице данжа (соло). */
final readonly class DungeonLeaderboardDTO
{
    /**
     * @param  list<DungeonLeaderboardRowDTO>  $weekTop
     * @param  list<DungeonLeaderboardRowDTO>  $lastWeekTop
     * @param  list<DungeonWeeklyPrizeDTO>  $prizes
     */
    public function __construct(
        public int $myWeeklyBest,
        public int $myAllTimeBest,
        public ?int $myPlace,
        public array $weekTop,
        public array $lastWeekTop,
        public array $prizes,
        public int $prizeMinWave,
        public string $weekEndsAt,
        public string $itemTooltipScript = '',
    ) {}
}
