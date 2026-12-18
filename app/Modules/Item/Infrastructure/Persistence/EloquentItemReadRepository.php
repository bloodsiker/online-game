<?php

declare(strict_types=1);

namespace App\Modules\Item\Infrastructure\Persistence;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Item\Domain\Contracts\ItemReadRepository;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentItemReadRepository implements ItemReadRepository
{
    public function findItem(int $id): ?Item
    {
        return Item::find($id);
    }

    /** Таблицы, где лежат экземпляры предметов со своим count. */
    private const STACK_TABLES = ['backpacks', 'warehouses', 'clan_warehouses', 'item_on_locations', 'item_container_entries', 'item_in_chest', 'auctions'];

    public function stackCount(int $itemId): int
    {
        foreach (self::STACK_TABLES as $table) {
            $count = DB::table($table)->where('item_id', $itemId)->max('count');
            if ($count !== null) {
                return max(1, (int) $count);
            }
        }

        return 1;
    }

    public function findChestWithItems(int $id): ?Item
    {
        return Item::with('itemsInChest.itemInfo.instantReward')->find($id);
    }

    public function getLocationItems(User $user): Collection
    {
        $query = ItemOnLocation::visible()
            ->with(['item', 'item.itemInfo.lockConfig'])
            ->where('location_id', $user->location_id);

        $dungeonSessionId = null;
        if ($user->currentLocation->dungeon_id !== null) {
            $session = DungeonSession::where('user_id', $user->id)->first();
            $dungeonSessionId = $session?->monsterSessionId();
        }

        if ($dungeonSessionId !== null) {
            $query->where('dungeon_session_id', $dungeonSessionId);
        } else {
            $query->whereNull('dungeon_session_id');
        }

        return $query->get();
    }

    public function getOnlineUsersOnLocation(User $user): Collection
    {
        return User::with(['player'])
            ->where('location_id', $user->location_id)
            ->whereNot('id', $user->id)
            ->where('last_online_at', '>', now()->subMinutes((int) config('game.online_timeout_minutes', 30)))
            ->orderByDesc('last_online_at')
            ->get();
    }

    public function findUser(int $id): ?User
    {
        return User::find($id);
    }
}
