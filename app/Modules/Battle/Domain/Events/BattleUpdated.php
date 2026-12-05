<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Сигнал участникам боя: состояние изменилось (удар, эффект, вход/выход игрока).
 * Данных не несёт — страница боя сама перечитывает актуальное состояние.
 * Шлётся сразу (без очереди): очередь на database-драйвере дала бы лишнюю запись в jobs на каждый удар.
 */
final class BattleUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;
    use InteractsWithSockets;

    public function __construct(
        public readonly int $battleId,
        public readonly ?int $userId,
    ) {}

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('battle.'.$this->battleId)];
    }

    public function broadcastAs(): string
    {
        return 'battle.updated';
    }

    /** @return array{battleId: int, userId: int|null} */
    public function broadcastWith(): array
    {
        return ['battleId' => $this->battleId, 'userId' => $this->userId];
    }
}
