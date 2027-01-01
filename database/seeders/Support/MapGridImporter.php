<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MapGridImporter
{
    /** @param array<string, string> $mapName Localized map name */
    public function import(
        array $cells,
        string $folder,
        string $slug,
        array $mapName,
        array $entranceName,
        int $parentLocation,
        string $parentDirection,
        int $entrance,
    ): int {
        $directions = [
            'north' => [-1, 0, 'bt', 'south'],
            'east' => [0, 1, 'br', 'west'],
            'south' => [1, 0, 'bb', 'north'],
            'west' => [0, -1, 'bl', 'east'],
        ];
        $returnDirection = match ($parentDirection) {
            'up' => 'down',
            'down' => 'up',
            default => $directions[$parentDirection][3],
        };
        $now = now();
        $locations = [];
        $transitions = [];

        foreach ($cells as $rowIndex => $row) {
            foreach ($row as $columnIndex => [$id, $borders]) {
                $name = $id === $entrance
                    ? $entranceName
                    : array_map(static fn (string $label): string => $label.' №'.$id, $mapName);
                $locations[$id] = [
                    'id' => $id,
                    'name' => json_encode($name, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $walls = explode(' ', $borders);
                foreach ($directions as $direction => [$dr, $dc, $wall]) {
                    $transitions[$id][$direction] = in_array($wall, $walls, true)
                        ? null
                        : ($cells[$rowIndex + $dr][$columnIndex + $dc][0] ?? null);
                }
            }
        }
        if (! isset($locations[$entrance]) || ($transitions[$entrance][$returnDirection] ?? null) !== null) {
            throw new RuntimeException('Вход отсутствует на сетке или его сторона уже занята.');
        }
        $transitions[$entrance][$returnDirection] = $parentLocation;

        return DB::transaction(function () use ($locations, $transitions, $folder, $slug, $mapName, $entrance, $parentLocation, $parentDirection, $returnDirection, $now): int {
            $parent = DB::table('locations')->where('id', $parentLocation)->lockForUpdate()->first();
            if ($parent === null || $parent->map_id === null) {
                throw new RuntimeException('Локация '.$parentLocation.' не найдена или не привязана к карте.');
            }
            if ($parent->{$parentDirection} !== null && (int) $parent->{$parentDirection} !== $entrance) {
                throw new RuntimeException('Выход из локации '.$parentLocation.' уже занят.');
            }

            $ids = array_keys($locations);
            $existing = DB::table('maps')->where('folder', $folder)->first();
            if ($existing !== null) {
                $count = DB::table('locations')->where('map_id', $existing->id)->whereIn('id', $ids)->count();
                $returnLocation = DB::table('locations')->where('id', $entrance)->value($returnDirection);
                if ($existing->slug !== $slug || (int) $existing->parent_id !== (int) $parent->map_id
                    || (int) $existing->resp_location_id !== $entrance || $count !== count($ids)
                    || (int) $returnLocation !== $parentLocation || (int) $parent->{$parentDirection} !== $entrance) {
                    throw new RuntimeException('Карта '.$mapName['ru'].' уже существует с несовместимыми данными.');
                }

                return (int) $existing->id;
            }
            if (DB::table('maps')->where('slug', $slug)->exists()) {
                throw new RuntimeException('Адрес карты уже занят.');
            }
            $occupied = DB::table('locations')->whereIn('id', $ids)->value('id');
            if ($occupied !== null) {
                throw new RuntimeException('ID локации уже занят: '.$occupied);
            }

            DB::table('locations')->insert(array_values($locations));
            $mapId = DB::table('maps')->insertGetId([
                'parent_id' => $parent->map_id,
                'name' => json_encode($mapName, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'folder' => $folder,
                'slug' => $slug,
                'resp_location_id' => $entrance,
                'has_gathering_field' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($transitions as $id => $links) {
                DB::table('locations')->where('id', $id)->update($links + ['map_id' => $mapId]);
            }
            DB::table('locations')->where('id', $parentLocation)->update([
                $parentDirection => $entrance,
                'updated_at' => $now,
            ]);

            return $mapId;
        });
    }
}
