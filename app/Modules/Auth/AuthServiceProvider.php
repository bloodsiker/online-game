<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\Modules\Auth\Application\Listeners\ActivateLoginSession;
use App\Modules\Auth\Application\Listeners\RecordLoginHistory;
use App\Modules\Auth\Presentation\Console\UpdateGeoIpDatabase;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([UpdateGeoIpDatabase::class]);
        }

        Event::listen(Login::class, ActivateLoginSession::class);
        Event::listen(Login::class, RecordLoginHistory::class);

        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'auth');

        RateLimiter::for('game-login', function (Request $request): array {
            $email = $request->input('email');
            $login = is_string($email) ? mb_strtolower(trim($email)) : '';

            return [
                Limit::perMinute(12)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.hash('sha256', $login)),
            ];
        });

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');
    }
}
