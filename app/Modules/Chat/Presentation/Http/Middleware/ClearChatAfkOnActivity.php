<?php

declare(strict_types=1);

namespace App\Modules\Chat\Presentation\Http\Middleware;

use App\Modules\Chat\Application\Services\ChatAfkService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Любое действие игрока (POST/PUT/PATCH/DELETE) снимает режим АФК.
 * Фоновые запросы (heartbeat, авторизация сокетов) и само управление АФК — не действия.
 */
final class ClearChatAfkOnActivity
{
    private const PASSIVE_ROUTES = [
        'player.heartbeat',
        'auth.session.client-info',
        'logout',
        'chat.afk',
        'chat.afk.update',
        'telegram.mini-app.chat.auth',
    ];

    public function __construct(private readonly ChatAfkService $afk) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->afk_since !== null && $this->isActivity($request)) {
            $this->afk->disable($user);
        }

        return $next($request);
    }

    private function isActivity(Request $request): bool
    {
        if ($request->isMethodSafe() || $request->is('broadcasting/auth')) {
            return false;
        }

        $route = $request->route()?->getName();
        if (in_array($route, self::PASSIVE_ROUTES, true)) {
            return false;
        }

        // Сама команда /afk в чате управляет режимом и не должна его тут же снимать.
        return ! ($route === 'chat.send' && ChatAfkService::parseCommand((string) $request->input('message')) !== null);
    }
}
