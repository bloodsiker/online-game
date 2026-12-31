<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use App\Services\Admin\Dashboard\DashboardStatistics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Тяжёлые агрегаты (экономика, графики) кешируются, «живые» блоки считаются на каждый заход. */
    private const HEAVY_CACHE_SECONDS = 300;

    public function index(Request $request, DashboardStatistics $stats): View
    {
        if ($request->boolean('fresh')) {
            Cache::forget('admin.dashboard.heavy');
        }

        $heavy = Cache::remember('admin.dashboard.heavy', self::HEAVY_CACHE_SECONDS, fn (): array => [
            'economyTiles' => $stats->economyTiles(),
            'topShopItems' => $stats->topShopItems(),
            'auction' => $stats->auction(),
            'activityCharts' => $stats->activityCharts(),
            'levelDistribution' => $stats->levelDistribution(),
            'raceDistribution' => $stats->raceDistribution(),
            'generatedAt' => now(),
        ]);

        $recentPlayers = User::with('player.race')
            ->whereNotNull('last_online_at')
            ->orderByDesc('last_online_at')
            ->limit(8)
            ->get();

        $recentBattles = Battle::with(['location', 'detailsWithUsers.user', 'detailsWithMonsters.locationMonster.monster'])
            ->where('status', BattleStatus::FINISH)
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'tiles' => $stats->tiles(),
            'alerts' => $stats->alerts(),
            'worldEvents' => $stats->activeWorldEvents(),
            'festival' => $stats->festival(),
            'campaigns' => $stats->holidayCampaigns(),
            'bossKills' => $stats->bossKills(),
            'bossKillsCount' => $stats->bossKillsCount(),
            'dungeons' => $stats->dungeons(),
            'weather' => $stats->weather(),
            'notableDrops' => $stats->notableDrops(),
            'dropsCount' => $stats->dropsCount(),
            'rareItemMovements' => $stats->rareItemMovements(),
            'recentPlayers' => $recentPlayers,
            'recentBattles' => $recentBattles,
            ...$heavy,
        ]);
    }
}
