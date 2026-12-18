<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Domain\Contracts;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonCooldown;
use Carbon\Carbon;

interface DungeonCooldownRepository
{
    public function findPersonal(int $dungeonId, int $userId): ?DungeonCooldown;

    /**
     * @param  list<int>  $dungeonIds
     * @return array<int, int> Remaining seconds keyed by dungeon ID.
     */
    public function personalRemainingSeconds(int $userId, array $dungeonIds, Carbon $now): array;

    public function findGlobal(int $dungeonId): ?DungeonCooldown;

    public function isPersonalOnCooldown(int $dungeonId, int $userId): bool;

    public function isGlobalOnCooldown(int $dungeonId): bool;

    public function setPersonal(int $dungeonId, int $userId, Carbon $availableAt): void;

    public function setGlobal(int $dungeonId, Carbon $availableAt): void;
}
