<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\DTOs;

final readonly class DungeonLeaderboardRowDTO
{
    public function __construct(
        public int $place,
        public int $userId,
        public string $userName,
        public int $wave,
        public string $achievedAt,
        public bool $isMe,
    ) {}
}
