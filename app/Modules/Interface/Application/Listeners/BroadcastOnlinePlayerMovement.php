<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\Listeners;

use App\Modules\Interface\Application\Services\OnlineLocationScope;
use App\Modules\Interface\Domain\Events\OnlinePlayerMoved;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final readonly class BroadcastOnlinePlayerMovement
{
    public function __construct(private OnlineLocationScope $scope) {}

    public function handle(UserLocationChanged $event): void
    {
        $user = User::without('player')->with('currentLocation')->find($event->userId);
        if ($user === null) {
            return;
        }

        OnlinePlayerMoved::dispatch(
            userId: $event->userId,
            locationId: (int) $user->location_id,
            locationScope: $this->scope->forUser($user),
        );
    }
}
