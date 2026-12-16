<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\UseCases;

use App\Modules\Interface\Application\DTOs\WhoPageDTO;
use App\Modules\Interface\Application\Mappers\WhoPageViewMapper;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;

class GetWhoPage
{
    public function __construct(
        private readonly InterfaceReadRepository $readRepository,
        private readonly WhoPageViewMapper $mapper,
        private readonly LocationReadRepository $locations,
    ) {}

    public function execute(User $user): WhoPageDTO
    {
        $threshold = Carbon::now()->subMinutes((int) config('game.who_online_timeout_minutes', 5));

        return $this->mapper->map(
            $this->locations->getLocationUsers(locationId: $user->location_id, user: $user),
            $this->readRepository->getOnlineUsers($threshold),
            $threshold,
        );
    }
}
