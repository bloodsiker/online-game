<?php

declare(strict_types=1);

namespace App\Modules\Chat\Domain\Events;

use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Игрок включил или выключил режим АФК — список онлайн обновляет значок без перезагрузки. */
final class ChatAfkChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly ?string $afkSince,
        public readonly ?string $afkMessage,
    ) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('online');
    }

    public function broadcastAs(): string
    {
        return 'chat.afk.changed';
    }

    /** @return array{user_id: int, afk_since: ?string, afk_message: ?string} */
    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'afk_since' => $this->afkSince,
            'afk_message' => $this->afkMessage,
        ];
    }
}
