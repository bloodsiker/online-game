<?php

declare(strict_types=1);

namespace App\Modules\Location\Infrastructure\Persistence;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationGate;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Structure\Prison\Infrastructure\Persistence\Models\PlayerDetention;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class EloquentLocationReadRepository implements LocationReadRepository
{
    public function findLocationOrFail(int $locationId): Location
    {
        return Location::with([
            'npcs' => static fn ($query) => $query->where('is_active', true),
            'structures.actions',
        ])->findOrFail($locationId);
    }

    public function getMonstersOnLocation(int $locationId, ?User $user = null): Collection
    {
        $query = MonsterOnLocation::with('monster')
            ->where('location_id', $locationId)
            ->where('active', 1)
            ->shownOnLocation()
            ->revealedTo($user);

        $session = $user !== null ? DungeonSession::query()->where('user_id', $user->id)->first() : null;
        if ($session !== null) {
            $query->where('dungeon_session_id', $session->monsterSessionId());
        } elseif ($user?->currentLocation?->dungeon_id !== null) {
            return collect();
        } elseif ($user !== null) {
            $query->whereNull('dungeon_session_id');
        }

        return $query->get();
    }

    public function getLocationUsers(int $locationId, ?User $user = null): Collection
    {
        $session = $user !== null ? DungeonSession::query()->where('user_id', $user->id)->first() : null;
        $runId = $session?->dungeon_run_id;
        $scope = match (true) {
            $runId !== null => ':run:'.$runId,
            $session !== null => ':session:'.$session->monsterSessionId(),
            default => '',
        };
        $cacheKey = 'who:users_on_location:'.$locationId.$scope;
        $lastSeenSince = now()->subSeconds(User::LOCATION_PRESENCE_SECONDS)->startOfSecond();

        return Cache::remember(
            $cacheKey,
            now()->addSeconds(60),
            function () use ($locationId, $user, $session, $runId, $lastSeenSince): Collection {
                $query = User::with(['player', 'clanMembership.clan', 'activeChatMute'])
                    ->where('location_id', $locationId)
                    ->where('last_online_at', '>=', $lastSeenSince)
                    ->whereNotIn('id', PlayerDetention::query()
                        ->select('user_id')
                        ->whereNotNull('user_id')
                        ->active());

                if ($runId !== null) {
                    $query->whereIn('id', DungeonSession::query()->where('dungeon_run_id', $runId)->select('user_id'));
                } elseif ($session !== null) {
                    $rootId = $session->monsterSessionId();
                    $query->whereIn('id', DungeonSession::query()
                        ->whereKey($rootId)
                        ->orWhere('primary_session_id', $rootId)
                        ->select('user_id'));
                } elseif ($user?->currentLocation?->dungeon_id !== null) {
                    return collect();
                }

                return $query->orderByDesc('last_online_at')->get();
            },
        )->filter(static fn (User $candidate): bool => $candidate->last_online_at?->gte($lastSeenSince) ?? false)->values();
    }

    public function findDungeonSessionByUserId(int $userId): ?DungeonSession
    {
        return DungeonSession::with('dungeon')->where('user_id', $userId)->first();
    }

    public function findTeleportUseGate(int $shareItemId, int $fromLocationId): ?LocationGate
    {
        return LocationGate::query()
            ->where('share_item_id', $shareItemId)
            ->where('mode', 'teleport_use')
            ->where('from_location_id', $fromLocationId)
            ->first();
    }

    public function getTeleportUseShareItemIds(int $fromLocationId): array
    {
        return LocationGate::query()
            ->where('mode', 'teleport_use')
            ->where('from_location_id', $fromLocationId)
            ->distinct()
            ->pluck('share_item_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function getItemsOnLocation(User $user, int $locationId): Collection
    {
        return $this->visibleItemsOnLocationQuery($user, $locationId)
            ->with(['item', 'item.itemInfo.lockConfig'])
            ->get();
    }

    public function countItemsOnLocation(User $user, int $locationId): int
    {
        return $this->visibleItemsOnLocationQuery($user, $locationId)->count();
    }

    private function visibleItemsOnLocationQuery(User $user, int $locationId): Builder
    {
        $query = ItemOnLocation::visible()
            ->where('location_id', $locationId);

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

        return $query;
    }
}
