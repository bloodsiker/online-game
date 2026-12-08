<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Domain\Contracts;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRecord;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface DungeonRecordRepository
{
    /** Поднимает недельный рекорд игрока до $wave (если он больше текущего). */
    public function recordWave(int $dungeonId, int $userId, int $wave, int $partySize, CarbonInterface $at): void;

    /** @return Collection<int, DungeonRecord> */
    public function weeklyTop(int $dungeonId, CarbonInterface $weekStart, bool $isGroup, int $limit): Collection;

    public function weeklyBest(int $dungeonId, int $userId, CarbonInterface $weekStart, bool $isGroup): int;

    /** Место игрока в недельном рейтинге (больше этаж — выше; при равенстве выше тот, кто раньше). */
    public function weeklyPlace(int $dungeonId, int $userId, CarbonInterface $weekStart, bool $isGroup): ?int;

    public function allTimeBest(int $dungeonId, int $userId, bool $isGroup): int;
}
