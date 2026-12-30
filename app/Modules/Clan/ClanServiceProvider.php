<?php

declare(strict_types=1);

namespace App\Modules\Clan;

use App\Modules\Clan\Application\Listeners\BroadcastClanMembershipToOnline;
use App\Modules\Clan\Domain\Contracts\TransactionManager;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Clan\Domain\Repositories\ClanRepositoryInterface;
use App\Modules\Clan\Infrastructure\Persistence\EloquentClanRepository;
use App\Modules\Clan\Infrastructure\Persistence\LaravelTransactionManager;
use App\Modules\Clan\Presentation\Console\SimulateClanExperience;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ClanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClanRepositoryInterface::class, EloquentClanRepository::class);
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'clan');

        ClanMember::created(fn (ClanMember $member) => app(BroadcastClanMembershipToOnline::class)->joined($member));
        ClanMember::deleted(fn (ClanMember $member) => app(BroadcastClanMembershipToOnline::class)->left($member));

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SimulateClanExperience::class]);
        }
    }
}
