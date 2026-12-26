<?php

declare(strict_types=1);

namespace App\Modules\Item;

use App\Modules\Item\Domain\Contracts\ItemReadRepository;
use App\Modules\Item\Domain\Contracts\PlayerBattleStatus;
use App\Modules\Item\Infrastructure\Persistence\EloquentItemReadRepository;
use App\Modules\Item\Infrastructure\Persistence\EloquentPlayerBattleStatus;
use App\Modules\Item\Presentation\Console\DeleteExpiredLocationItems;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ItemServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ItemReadRepository::class, EloquentItemReadRepository::class);
        $this->app->bind(PlayerBattleStatus::class, EloquentPlayerBattleStatus::class);
    }

    public function boot(): void
    {
        // Без проверки runningInConsole: задачу вызывает и планировщик из админки («Запустить сейчас»).
        $this->commands([DeleteExpiredLocationItems::class]);

        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'item');

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');
    }
}
