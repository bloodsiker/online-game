<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\DTOs;

final readonly class LocationDungeonSessionDTO
{
    public function __construct(
        public string $name,
        public bool $isSurvival,
        public bool $isTower,
        public ?int $currentWave,
        public ?int $waveCount,
        public ?int $currentStageNumber,
        public ?string $currentStageName,
        public bool $allCleared,
        public ?int $expiresAtTimestamp,
        public bool $canExit,
        public string $exitUrl,
        public int $sessionId = 0,
        public bool $isEndless = false,
        public bool $waveCleared = false,
        public int $pendingGold = 0,
        public ?int $wavesToCheckpoint = null,
        public bool $canStartNextWave = false,
        public ?string $nextWaveUrl = null,
        public int $aliveMonsters = 0,
        public ?int $checkpointEvery = null,
    ) {}
}
