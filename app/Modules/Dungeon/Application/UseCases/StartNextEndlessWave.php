<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\UseCases;

use App\Modules\Dungeon\Application\Services\DungeonCoordinator;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final readonly class StartNextEndlessWave
{
    public function __construct(
        private DungeonCoordinator $coordinator,
    ) {}

    public function execute(User $user): int
    {
        return $this->coordinator->startNextEndlessWave($user);
    }
}
