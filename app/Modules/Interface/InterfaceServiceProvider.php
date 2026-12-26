<?php

declare(strict_types=1);

namespace App\Modules\Interface;

use App\Modules\Interface\Application\Listeners\BroadcastOnlineCountFromSocket;
use App\Modules\Interface\Application\Listeners\BroadcastOnlinePlayerMovement;
use App\Modules\Interface\Application\Listeners\SendOnlineLocationsFromSocket;
use App\Modules\Interface\Application\Listeners\UpdatePlayerPresenceFromSocket;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Interface\Domain\Events\OnlinePlayerStatusChanged;
use App\Modules\Interface\Infrastructure\Persistence\EloquentInterfaceReadRepository;
use App\Modules\Interface\Presentation\Console\ProcessPlayerStates;
use App\Modules\Interface\Presentation\Http\GameTranslationsController;
use App\Modules\Interface\Presentation\Services\GameClientTranslations;
use App\Modules\Player\Domain\Events\PlayerInjured;
use App\Modules\Player\Domain\Events\PlayerLeveledUp;
use App\Modules\User\Domain\Events\UserLocationChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Reverb\Events\ChannelRemoved;
use Laravel\Reverb\Events\MessageReceived;

class InterfaceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InterfaceReadRepository::class, EloquentInterfaceReadRepository::class);
        $this->app->singleton(GameClientTranslations::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ProcessPlayerStates::class]);
        }

        Event::listen(MessageReceived::class, UpdatePlayerPresenceFromSocket::class);
        Event::listen(MessageReceived::class, BroadcastOnlineCountFromSocket::class);
        Event::listen(MessageReceived::class, SendOnlineLocationsFromSocket::class);
        Event::listen(ChannelRemoved::class, BroadcastOnlineCountFromSocket::class);
        Event::listen(UserLocationChanged::class, BroadcastOnlinePlayerMovement::class);
        Event::listen(PlayerInjured::class, static function (PlayerInjured $event): void {
            OnlinePlayerStatusChanged::dispatch((int) $event->player->user_id, [
                'injury_expires_at' => $event->injury->expires_at->toIso8601String(),
            ]);
        });

        // Уровень в presence-канале «online» фиксируется при входе; при повышении рассылаем новый, иначе список онлайна показывает старый.
        Event::listen(PlayerLeveledUp::class, static function (PlayerLeveledUp $event): void {
            OnlinePlayerStatusChanged::dispatch((int) $event->player->user_id, ['lvl' => (int) $event->player->lvl]);
        });

        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'interface');

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');

        // Словарь переводов JS — статический по сути файл: без группы web (сессии, cookies), чтобы его кэшировали браузер и прокси.
        Route::get('/game-translations/{locale}', GameTranslationsController::class)
            ->whereIn('locale', GameClientTranslations::LOCALES)
            ->name('game.translations');
    }
}
