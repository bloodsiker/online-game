<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury;

use App\Modules\Dungeon\Domain\Events\DungeonSessionClosed;
use App\Modules\GodTreasury\Application\Listeners\CleanupGodTreasuryRun;
use App\Modules\GodTreasury\Application\Services\GodTreasuryPanel;
use App\Modules\GodTreasury\Console\InstallGodTreasuryTestMap;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

final class GodTreasuryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'god-treasury');
        if ($this->app->runningInConsole()) {
            $this->commands([InstallGodTreasuryTestMap::class]);
        }
        Route::middleware('web')->group(__DIR__.'/Presentation/Http/Route/web.php');
        Route::middleware(['web', 'isAdmin'])
            ->prefix('admin')
            ->name('admin.')
            ->group(__DIR__.'/Presentation/Http/Route/admin.php');
        Event::listen(DungeonSessionClosed::class, CleanupGodTreasuryRun::class);
        View::composer('location::context', static function ($view): void {
            $view->with('godTreasury', Auth::check() ? app(GodTreasuryPanel::class)->forUser(Auth::user()) : null);
        });
    }
}
