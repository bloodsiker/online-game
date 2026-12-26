<?php

declare(strict_types=1);

namespace App\Support\Octane;

use Laravel\Octane\Events\RequestHandled;

/**
 * Laravel кэширует экземпляр контроллера на объекте маршрута (Route::getController()), а маршруты живут
 * весь срок воркера Octane. Без сброса контроллер и всё, что он получил в конструкторе (PlayerStatService,
 * EffectBonusService и другие сервисы с памятью на запрос), переходили бы в следующий запрос другого игрока.
 * Сбрасываем контроллер обработанного маршрута — следующий запрос соберёт его заново, как при PHP-FPM.
 */
final class FlushRouteController
{
    public function handle(RequestHandled $event): void
    {
        $event->request->route()?->flushController();
    }
}
