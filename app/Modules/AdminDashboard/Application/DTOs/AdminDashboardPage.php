<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Все блоки главной страницы админки — имена свойств совпадают с переменными шаблона. */
final readonly class AdminDashboardPage
{
    /**
     * @param  Collection<int, DashboardTile>  $tiles
     * @param  Collection<int, DashboardAlert>  $alerts
     * @param  Collection<int, array{title: string, progress: ?int, meta: string}>  $worldEvents
     * @param  Collection<int, array{title: string, meta: string}>  $campaigns
     * @param  Collection<int, array{monster: string, player: string, turns: int, ago: string}>  $bossKills
     * @param  Collection<int, array{map: string, weather: string, until: string}>  $weather
     * @param  Collection<int, array<string, mixed>>  $notableDrops
     * @param  Collection<int, array<string, mixed>>  $rareItemMovements
     * @param  Collection<int, mixed>  $recentPlayers
     * @param  Collection<int, mixed>  $recentBattles
     * @param  Collection<int, DashboardTile>  $economyTiles
     * @param  Collection<int, array{name: string, quantity: int, gold: int, diamonds: int}>  $topShopItems
     * @param  Collection<int, DashboardSeries>  $activityCharts
     * @param  Collection<int, array{name: string, total: int, share: int}>  $raceDistribution
     */
    public function __construct(
        public Collection $tiles,
        public Collection $alerts,
        public Collection $worldEvents,
        public ?DashboardFestival $festival,
        public Collection $campaigns,
        public Collection $bossKills,
        public int $bossKillsCount,
        public DashboardDungeons $dungeons,
        public Collection $weather,
        public Collection $notableDrops,
        public int $dropsCount,
        public Collection $rareItemMovements,
        public Collection $recentPlayers,
        public Collection $recentBattles,
        public Collection $economyTiles,
        public Collection $topShopItems,
        public DashboardAuction $auction,
        public Collection $activityCharts,
        public DashboardSeries $levelDistribution,
        public Collection $raceDistribution,
        public CarbonInterface $generatedAt,
    ) {}

    /** @return array<string, mixed> */
    public function toViewData(): array
    {
        return get_object_vars($this);
    }
}
