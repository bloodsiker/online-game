<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\UseCases;

use App\Modules\Dungeon\Application\UseCases\ExpireDungeonSession;
use App\Modules\Location\Application\DTOs\MoveResultDTO;
use App\Modules\Location\Application\Services\PlayerMovementService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use App\Modules\Weather\Application\Services\WeatherService;

class MoveToLocation
{
    public function __construct(
        private readonly PlayerMovementService $playerMovementService,
        private readonly ExpireDungeonSession $expireDungeonSession,
        private readonly WeatherService $weather,
    ) {}

    public function execute(User $user, string $direction): void
    {
        $expired = $this->expireDungeonSession->execute($user);
        if ($expired) {
            session()->flash('message', 'Время этажа истекло! Вы выброшены из данжа.');
        }

        $result = $expired
            ? MoveResultDTO::blocked('Время этажа истекло.')
            : $this->playerMovementService->move($user, $direction);

        if (! $result->success) {
            session()->flash('message', $result->message);
        } elseif ($result->notice !== null) {
            session()->flash('message', $result->notice);
        } elseif (($knockback = $this->weather->hurricaneKnockback($user)) !== null) {
            session()->flash('message', $knockback);
        }
    }
}
