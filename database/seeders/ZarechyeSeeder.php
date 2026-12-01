<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class ZarechyeSeeder extends Seeder
{
    private const FIRST_LOCATION_ID = 1705;

    private const LAST_LOCATION_ID = 1758;

    private const ENTRANCE_LOCATION_ID = 35;

    private const PARENT_MAP_FOLDER = 'city/main';

    private const MAP_FOLDER = 'subcity/zarechye';

    private const MAP_SLUG = 'W3stL4nd9X';

    public function run(): void
    {
        $moves = $this->topology();

        $created = DB::transaction(function () use ($moves): int {
            $now = now();
            $parentMap = DB::table('maps')->where('folder', self::PARENT_MAP_FOLDER)->first(['id']);

            if ($parentMap === null) {
                throw new LogicException('Не найдена карта Города Нейрин.');
            }

            $parentMapId = (int) $parentMap->id;
            $entrance = DB::table('locations')->where('id', self::ENTRANCE_LOCATION_ID)
                ->lockForUpdate()->first(['id', 'map_id', 'west']);

            if ($entrance === null || (int) $entrance->map_id !== $parentMapId) {
                throw new LogicException('Локация 35 должна принадлежать карте Города Нейрин.');
            }

            if ($entrance->west !== null && (int) $entrance->west !== self::FIRST_LOCATION_ID) {
                throw new LogicException('Западный переход локации 35 уже занят другой локацией.');
            }

            $slugOwner = DB::table('maps')->where('slug', self::MAP_SLUG)
                ->where('folder', '!=', self::MAP_FOLDER)->exists();

            if ($slugOwner) {
                throw new LogicException('Slug новой карты уже принадлежит другой карте.');
            }

            $map = DB::table('maps')->where('folder', self::MAP_FOLDER)->lockForUpdate()->first();
            $mapName = json_encode([
                'ru' => 'Заречье',
                'uk' => 'Заріччя',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            if ($map === null) {
                $mapId = DB::table('maps')->insertGetId([
                    'parent_id' => $parentMapId,
                    'name' => $mapName,
                    'folder' => self::MAP_FOLDER,
                    'slug' => self::MAP_SLUG,
                    // До создания локаций используем существующую точку входа.
                    'resp_location_id' => self::ENTRANCE_LOCATION_ID,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $mapId = (int) $map->id;
                DB::table('maps')->where('id', $mapId)->update([
                    'parent_id' => $parentMapId,
                    'name' => $mapName,
                    'slug' => self::MAP_SLUG,
                    'updated_at' => $now,
                ]);
            }

            $locationIds = array_keys($moves);
            $foreignLocation = DB::table('locations')->whereIn('id', $locationIds)
                ->where(function ($query) use ($mapId): void {
                    $query->whereNull('map_id')->orWhere('map_id', '!=', $mapId);
                })->first(['id', 'map_id']);

            if ($foreignLocation !== null) {
                throw new LogicException(sprintf(
                    'Локация %d уже принадлежит другой карте (map_id=%s).',
                    $foreignLocation->id,
                    $foreignLocation->map_id ?? 'NULL',
                ));
            }

            $existing = DB::table('locations')->whereIn('id', $locationIds)
                ->lockForUpdate()->get()->keyBy('id');

            foreach ($existing as $id => $location) {
                foreach ($moves[$id] as $direction => $target) {
                    if ($location->{$direction} !== null && (int) $location->{$direction} !== $target) {
                        throw new LogicException("У локации {$id} уже занят переход {$direction}.");
                    }
                }
            }

            $new = [];
            foreach ($moves as $id => $directions) {
                if ($existing->has($id)) {
                    continue;
                }

                $new[] = [
                    'id' => $id,
                    'map_id' => $mapId,
                    'dungeon_id' => null,
                    'name' => json_encode([
                        'ru' => "Заречье — участок {$id}",
                        'uk' => "Заріччя — ділянка {$id}",
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'description' => json_encode([
                        'ru' => 'Тропа уходит от западных ворот Нейрина в незнакомые земли.',
                        'uk' => 'Стежка веде від західної брами Нейрина до незнайомих земель.',
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'image' => null,
                    'north' => null,
                    'south' => null,
                    'east' => null,
                    'west' => null,
                    'up' => null,
                    'down' => null,
                    'count_monster' => 0,
                    'percent_respawn_monster' => 0,
                    'time_not_attack' => 0,
                    'is_locked' => 0,
                    'last_respawn_monster_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($new, 100) as $chunk) {
                DB::table('locations')->insert($chunk);
            }

            foreach ($moves as $id => $directions) {
                DB::table('locations')->where('id', $id)->update([
                    'north' => $directions['north'],
                    'south' => $directions['south'],
                    'east' => $directions['east'],
                    'west' => $directions['west'],
                    'map_id' => $mapId,
                    'updated_at' => $now,
                ]);
            }

            DB::table('locations')->where('id', self::ENTRANCE_LOCATION_ID)->update([
                'west' => self::FIRST_LOCATION_ID,
                'updated_at' => $now,
            ]);
            DB::table('maps')->where('id', $mapId)->update([
                'resp_location_id' => self::FIRST_LOCATION_ID,
                'updated_at' => $now,
            ]);

            return count($new);
        });

        $this->command?->info("Заречье: создано {$created} локаций (1705–1758), переходы карты синхронизированы.");
    }

    /** @return array<int, array{north: ?int, south: ?int, east: ?int, west: ?int, up: null, down: null}> */
    private function topology(): array
    {
        $data = require resource_path('data/maps/zarechye.php');
        $cells = $data['cells'];
        $directions = [
            'north' => [-1, 0, 'bt', 'bb'],
            'south' => [1, 0, 'bb', 'bt'],
            'east' => [0, 1, 'br', 'bl'],
            'west' => [0, -1, 'bl', 'br'],
        ];
        $moves = [];

        foreach ($cells as $row => $columns) {
            foreach ($columns as $column => [$id, $walls]) {
                $wallSet = preg_split('/\s+/', trim($walls), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $moves[$id] = ['north' => null, 'south' => null, 'east' => null, 'west' => null, 'up' => null, 'down' => null];

                foreach ($directions as $direction => [$rowDelta, $columnDelta, $wall, $oppositeWall]) {
                    $neighbor = $cells[$row + $rowDelta][$column + $columnDelta] ?? null;
                    if ($neighbor === null || in_array($wall, $wallSet, true)) {
                        continue;
                    }

                    $neighborWalls = preg_split('/\s+/', trim($neighbor[1]), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    if (! in_array($oppositeWall, $neighborWalls, true)) {
                        $moves[$id][$direction] = $neighbor[0];
                    }
                }
            }
        }

        ksort($moves);
        if (array_keys($moves) !== range(self::FIRST_LOCATION_ID, self::LAST_LOCATION_ID)) {
            throw new LogicException('Сетка должна содержать локации 1705–1758 без повторов и пропусков.');
        }

        $moves[self::FIRST_LOCATION_ID]['east'] = self::ENTRANCE_LOCATION_ID;

        return $moves;
    }
}
