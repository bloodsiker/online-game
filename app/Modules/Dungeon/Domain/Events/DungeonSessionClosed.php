<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Domain\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Одиночная сессия подземелья закрыта: игрок вышел или истекло время. Модули подчищают свои данные. */
final readonly class DungeonSessionClosed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId, public int $sessionId, public int $dungeonId) {}
}
