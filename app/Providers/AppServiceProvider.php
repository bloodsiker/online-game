<?php

namespace App\Providers;

use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app('translator')->setFallback('ru');
        if (! in_array(app()->getLocale(), ['ru', 'uk'], true)) {
            app()->setLocale('ru');
        }
        View::composer(['main.index', 'auth.register', 'library::layout'], function ($view) {
            $tenMinutesAgo = Carbon::now()->subMinutes((int) config('game.online_timeout_minutes', 30));
            $onlineCount = User::where('last_online_at', '>=', $tenMinutesAgo)->count();
            $view->with('onlineCount', $onlineCount);
        });

        View::composer('*', function ($view) {
            if (str_starts_with($view->getName(), 'battle::')) {
                // Бойові в'юхи playerStatsScript не використовують —
                // не тягнемо skills на кожен удар.
                $view->with('playerStatsScript', '');

                return;
            }

            if (! auth()->check()) {
                $view->with('playerStatsScript', '');

                return;
            }

            $player = auth()->user()->player;
            if (! $player) {
                $view->with('playerStatsScript', '');

                return;
            }

            $player->loadMissing('skills');

            $view->with('playerStatsScript', sprintf(
                '<script>window.playerStats=%s;</script>',
                json_encode([
                    'lvl' => $player->lvl,
                    'strength' => (int) floor($player->strength),
                    'agility' => (int) floor($player->agility),
                    'intuition' => (int) floor($player->intuition),
                    'wisdom' => (int) floor($player->wisdom),
                    'intelligence' => (int) floor($player->intelligence),
                    'endurance' => (int) floor($player->endurance),
                    'skills' => $player->skills->pluck('lvl', 'skill_id'),
                ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            ));
        });
    }
}
