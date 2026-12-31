<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Dungeon\Domain\Contracts\DungeonSessionRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use Illuminate\Support\Facades\DB;

/** Монстры и предметы сессии данжа: спавн волн при входе и в режиме выживания, уборка после закрытия сессии. */
final class DungeonSpawner
{
    public function __construct(
        private readonly DungeonSessionRepository $sessionRepository,
        private readonly EndlessWaveService $endlessWaveService,
    ) {}

    public function spawnWaveOnLocation(Location $location, int $sessionId): void
    {
        $pool = $location->monsters;
        $count = max(1, $location->count_monster);

        if ($pool->isEmpty()) {
            return;
        }

        for ($i = 0; $i < $count; $i++) {
            $monster = $pool->random();
            MonsterOnLocation::query()->create([
                'location_id' => $location->id,
                'dungeon_session_id' => $sessionId,
                'monster_id' => $monster->id,
                'hp_now' => $monster->hp,
                'hp_max' => $monster->hp,
                'active' => 1,
                'aggression' => $monster->pivot->aggression ?? null,
            ]);
        }
    }

    public function spawnMonstersForSession(Dungeon $dungeon, int $sessionId, int $participants = 1): void
    {
        if ($dungeon->isEndless()) {
            DungeonSession::query()->whereKey($sessionId)->orWhere('primary_session_id', $sessionId)->update(['current_wave' => 1]);
            $this->endlessWaveService->spawnWave($dungeon, $sessionId, 1, $participants);

            return;
        }

        if ($dungeon->isSurvival()) {
            $location = Location::query()->with('monsters')->find($dungeon->first_location_id);
            if ($location !== null) {
                $this->spawnWaveOnLocation($location, $sessionId);
            }

            return;
        }

        $locations = Location::query()
            ->where('dungeon_id', $dungeon->id)
            ->with('monsters')
            ->get();

        foreach ($locations as $location) {
            foreach ($location->monsters as $monster) {
                MonsterOnLocation::query()->create([
                    'location_id' => $location->id,
                    'dungeon_session_id' => $sessionId,
                    'monster_id' => $monster->id,
                    'hp_now' => $monster->hp,
                    'hp_max' => $monster->hp,
                    'active' => 1,
                    'aggression' => $monster->pivot->aggression ?? null,
                ]);
            }
        }
    }

    public function cleanupSessionMonsters(DungeonSession $session, bool $force = false): void
    {
        $monsterSessionId = $session->monsterSessionId();

        if (! $force && $session->primary_session_id !== null) {
            return;
        }

        if (! $force && $this->sessionRepository->hasFollowers($session->id)) {
            return;
        }

        // Лог боя показывает монстра через его спавн (имя, уровень, HP), а внешний ключ обнуляет ссылку у участников
        // и раундов, когда спавн удалён, — поэтому спавны, на которые ссылаются бои, не удаляем: деактивируем и
        // отвязываем от похода (иначе каскад по сессии снёс бы их вместе с ней). Остальные удаляем как раньше;
        // отвязанные мёртвые спавны уберёт PruneDeadMonsterSpawns, когда бои уйдут по сроку хранения.
        MonsterOnLocation::query()
            ->where('dungeon_session_id', $monsterSessionId)
            ->where(fn ($query) => $query
                ->whereExists(fn ($used) => $used->selectRaw('1')->from('battle_details as bd')->whereColumn('bd.location_monster_id', 'monster_on_locations.id'))
                ->orWhereExists(fn ($used) => $used->selectRaw('1')->from('battle_rounds as br')->whereColumn('br.location_monster_id', 'monster_on_locations.id')))
            ->update(['active' => 0, 'dungeon_session_id' => null]);
        MonsterOnLocation::query()->where('dungeon_session_id', $monsterSessionId)->delete();
        $this->cleanupDungeonLocationItems($session->dungeon_id, $monsterSessionId);
    }

    public function cleanupDungeonLocationItems(int $dungeonId, int $dungeonSessionId): void
    {
        $locationIds = Location::query()->where('dungeon_id', $dungeonId)->pluck('id');

        if ($locationIds->isEmpty()) {
            return;
        }

        $itemIds = DB::table('item_on_locations')
            ->whereIn('location_id', $locationIds)
            ->where('dungeon_session_id', $dungeonSessionId)
            ->pluck('item_id');

        DB::table('item_on_locations')
            ->whereIn('location_id', $locationIds)
            ->where('dungeon_session_id', $dungeonSessionId)
            ->delete();

        if ($itemIds->isNotEmpty()) {
            DB::table('items')->whereIn('id', $itemIds)->delete();
        }
    }
}
