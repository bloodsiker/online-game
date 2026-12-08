<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence;

use App\Modules\Dungeon\Domain\Contracts\DungeonRecordRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRecord;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class EloquentDungeonRecordRepository implements DungeonRecordRepository
{
    public function recordWave(int $dungeonId, int $userId, int $wave, int $partySize, CarbonInterface $at): void
    {
        $isGroup = $partySize > 1;
        $record = DungeonRecord::query()->lockForUpdate()->firstOrNew([
            'dungeon_id' => $dungeonId,
            'user_id' => $userId,
            'week_start' => $at->copy()->startOfWeek()->toDateString(),
            'is_group' => $isGroup,
        ]);

        if ($record->exists && $record->best_wave >= $wave) {
            return;
        }

        $record->fill(['best_wave' => $wave, 'party_size' => $partySize, 'achieved_at' => $at])->save();
    }

    public function weeklyTop(int $dungeonId, CarbonInterface $weekStart, bool $isGroup, int $limit): Collection
    {
        return DungeonRecord::query()
            ->with('user')
            ->where('dungeon_id', $dungeonId)
            ->where('week_start', $weekStart->copy()->startOfWeek()->toDateString())
            ->where('is_group', $isGroup)
            ->orderByDesc('best_wave')
            ->orderBy('achieved_at')
            ->limit($limit)
            ->get();
    }

    public function weeklyBest(int $dungeonId, int $userId, CarbonInterface $weekStart, bool $isGroup): int
    {
        return (int) DungeonRecord::query()
            ->where('dungeon_id', $dungeonId)
            ->where('user_id', $userId)
            ->where('week_start', $weekStart->copy()->startOfWeek()->toDateString())
            ->where('is_group', $isGroup)
            ->value('best_wave');
    }

    public function weeklyPlace(int $dungeonId, int $userId, CarbonInterface $weekStart, bool $isGroup): ?int
    {
        $week = $weekStart->copy()->startOfWeek()->toDateString();
        $mine = DungeonRecord::query()
            ->where('dungeon_id', $dungeonId)
            ->where('user_id', $userId)
            ->where('week_start', $week)
            ->where('is_group', $isGroup)
            ->first();
        if ($mine === null) {
            return null;
        }

        return 1 + DungeonRecord::query()
            ->where('dungeon_id', $dungeonId)
            ->where('week_start', $week)
            ->where('is_group', $isGroup)
            ->where(fn ($query) => $query
                ->where('best_wave', '>', $mine->best_wave)
                ->orWhere(fn ($tie) => $tie->where('best_wave', $mine->best_wave)->where('achieved_at', '<', $mine->achieved_at)))
            ->count();
    }

    public function allTimeBest(int $dungeonId, int $userId, bool $isGroup): int
    {
        return (int) DungeonRecord::query()
            ->where('dungeon_id', $dungeonId)
            ->where('user_id', $userId)
            ->where('is_group', $isGroup)
            ->max('best_wave');
    }
}
