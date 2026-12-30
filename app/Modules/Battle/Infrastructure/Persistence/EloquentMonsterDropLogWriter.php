<?php

declare(strict_types=1);

namespace App\Modules\Battle\Infrastructure\Persistence;

use App\Modules\Battle\Domain\Contracts\MonsterDropLogWriter;
use App\Modules\Battle\Domain\Models\MonsterDropRecord;
use App\Modules\Battle\Infrastructure\Persistence\Models\MonsterDropLog;
use Throwable;

final class EloquentMonsterDropLogWriter implements MonsterDropLogWriter
{
    public function write(array $records): void
    {
        if ($records === []) {
            return;
        }

        $now = now();

        $rows = array_map(static fn (MonsterDropRecord $record): array => [
            'user_id' => $record->userId,
            'party_id' => $record->partyId,
            'clan_id' => $record->clanId,
            'monster_id' => $record->monsterId,
            'monster_name' => $record->monsterName !== null ? mb_substr($record->monsterName, 0, 255) : null,
            'is_boss' => $record->isBoss,
            'share_item_id' => $record->shareItemId,
            'item_id' => $record->itemId,
            'item_name' => $record->itemName !== null ? mb_substr($record->itemName, 0, 255) : null,
            'count' => max(1, $record->count),
            'delivery' => $record->delivery->value,
            'drop_chance' => $record->dropChance,
            'battle_id' => $record->battleId,
            'location_id' => $record->locationId,
            'map_id' => $record->mapId,
            'dungeon_session_id' => $record->dungeonSessionId,
            'created_at' => $now,
        ], $records);

        try {
            MonsterDropLog::query()->insert($rows);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function markPickedUp(int $itemId, int $userId): void
    {
        try {
            MonsterDropLog::query()
                ->where('item_id', $itemId)
                ->whereNull('picked_up_at')
                ->update(['picked_up_by_user_id' => $userId, 'picked_up_at' => now()]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
