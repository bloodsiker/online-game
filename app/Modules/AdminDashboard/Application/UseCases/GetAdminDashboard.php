<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\UseCases;

use App\Modules\AdminDashboard\Application\DTOs\AdminDashboardPage;
use App\Modules\AdminDashboard\Application\Queries\ActivityCharts;
use App\Modules\AdminDashboard\Application\Queries\AttentionAlerts;
use App\Modules\AdminDashboard\Application\Queries\EconomyOverview;
use App\Modules\AdminDashboard\Application\Queries\ItemFlow;
use App\Modules\AdminDashboard\Application\Queries\LiveWorld;
use App\Modules\AdminDashboard\Application\Queries\OverviewTiles;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Cache\Repository as Cache;

/** Собирает дашборд: тяжёлые агрегаты (экономика, графики) кешируются, «живые» блоки считаются на каждый заход. */
final class GetAdminDashboard
{
    // v2: DTO переехали в модуль — старые сериализованные значения не читаем.
    public const HEAVY_CACHE_KEY = 'admin.dashboard.heavy.v2';

    private const HEAVY_CACHE_SECONDS = 300;

    public function __construct(
        private readonly Cache $cache,
        private readonly OverviewTiles $overview,
        private readonly AttentionAlerts $alerts,
        private readonly LiveWorld $world,
        private readonly EconomyOverview $economy,
        private readonly ItemFlow $items,
        private readonly ActivityCharts $activity,
    ) {}

    public function execute(bool $fresh = false): AdminDashboardPage
    {
        if ($fresh) {
            $this->cache->forget(self::HEAVY_CACHE_KEY);
        }

        $heavy = $this->cache->remember(self::HEAVY_CACHE_KEY, self::HEAVY_CACHE_SECONDS, fn (): array => [
            'economyTiles' => $this->economy->economyTiles(),
            'topShopItems' => $this->economy->topShopItems(),
            'auction' => $this->economy->auction(),
            'activityCharts' => $this->activity->activityCharts(),
            'levelDistribution' => $this->activity->levelDistribution(),
            'raceDistribution' => $this->activity->raceDistribution(),
            'generatedAt' => now(),
        ]);

        return new AdminDashboardPage(
            tiles: $this->overview->tiles(),
            alerts: $this->alerts->alerts(),
            worldEvents: $this->world->activeWorldEvents(),
            festival: $this->world->festival(),
            campaigns: $this->world->holidayCampaigns(),
            bossKills: $this->world->bossKills(),
            bossKillsCount: $this->world->bossKillsCount(),
            dungeons: $this->world->dungeons(),
            weather: $this->world->weather(),
            notableDrops: $this->items->notableDrops(),
            dropsCount: $this->items->dropsCount(),
            rareItemMovements: $this->items->rareItemMovements(),
            recentPlayers: User::with('player.race')
                ->whereNotNull('last_online_at')
                ->orderByDesc('last_online_at')
                ->limit(8)
                ->get(),
            recentBattles: Battle::with(['location', 'detailsWithUsers.user', 'detailsWithMonsters.locationMonster.monster'])
                ->where('status', BattleStatus::FINISH)
                ->orderByDesc('updated_at')
                ->limit(8)
                ->get(),
            economyTiles: $heavy['economyTiles'],
            topShopItems: $heavy['topShopItems'],
            auction: $heavy['auction'],
            activityCharts: $heavy['activityCharts'],
            levelDistribution: $heavy['levelDistribution'],
            raceDistribution: $heavy['raceDistribution'],
            generatedAt: $heavy['generatedAt'],
        );
    }
}
