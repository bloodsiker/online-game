<?php

declare(strict_types=1);

namespace App\Modules\Interface\Domain\Events;

use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class OnlinePlayerMoved implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable;

    public function __construct(
        private int $userId,
        private int $locationId,
        private ?string $locationScope,
    ) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel('online');
    }

    public function broadcastAs(): string
    {
        return 'online.player.moved';
    }

    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'location_id' => $this->locationId,
            'location_scope' => $this->locationScope,
        ];
    }
}
