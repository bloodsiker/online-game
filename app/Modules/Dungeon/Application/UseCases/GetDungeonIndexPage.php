<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\UseCases;

use App\Modules\Dungeon\Application\DTOs\DungeonIndexPageDTO;
use App\Modules\Dungeon\Application\Mappers\DungeonViewMapper;
use App\Modules\Dungeon\Domain\Contracts\DungeonCooldownRepository;
use App\Modules\Dungeon\Domain\Contracts\DungeonReadRepository;

class GetDungeonIndexPage
{
    public function __construct(
        private readonly DungeonReadRepository $readRepository,
        private readonly GetActiveDungeonSession $getActiveDungeonSession,
        private readonly DungeonViewMapper $mapper,
        private readonly DungeonCooldownRepository $cooldowns,
    ) {}

    public function execute(int $userId): DungeonIndexPageDTO
    {
        $dungeons = $this->readRepository->getActive();

        return $this->mapper->mapIndex(
            $dungeons,
            $this->getActiveDungeonSession->execute($userId),
            $this->cooldowns->personalRemainingSeconds($userId, $dungeons->pluck('id')->all(), now()),
        );
    }
}
