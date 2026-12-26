<?php

declare(strict_types=1);

namespace App\Modules\Player;

use App\Modules\Player\Application\Listeners\RecalculatePlayerModification;
use App\Modules\Player\Application\Listeners\RecalculatePlayerStats;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Domain\Events\PlayerChangeStat;
use App\Modules\Player\Domain\Events\PlayerLevelChanged;
use App\Modules\Player\Domain\Repositories\PlayerRepositoryInterface;
use App\Modules\Player\Infrastructure\Persistence\EloquentPlayerRepository;
use App\Modules\Player\Presentation\Console\RecalculatePlayersHp;
use App\Modules\Player\Presentation\Console\RecalibrateLeveling;
use App\Modules\Player\Presentation\Console\SetPlayerLevel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PlayerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One stat sheet cache per HTTP request / queue job (Octane-safe).
        $this->app->scoped(PlayerStatService::class);

        $this->app->bind(
            PlayerRepositoryInterface::class,
            EloquentPlayerRepository::class,
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([RecalculatePlayersHp::class, SetPlayerLevel::class, RecalibrateLeveling::class]);
        }

        Event::listen(PlayerChangeStat::class, RecalculatePlayerModification::class);
        Event::listen(PlayerLevelChanged::class, RecalculatePlayerStats::class);

        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'player');

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');
    }
}
