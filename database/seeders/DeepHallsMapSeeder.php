<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DeepHallsMapSeeder extends Seeder
{
    private const FOLDER = 'subcity/deep_halls';

    private const SLUG = 'NCL7EkjnSc';

    private const PARENT_LOCATION = 2261;

    private const ENTRANCE = 2262;

    public function run(): void
    {
        $grid = require resource_path('data/maps/deep_halls.php');
        $cells = $grid['cells'];
        $locationNames = $this->locationNames($cells);
        $locationTexts = $this->locationTexts($cells);

        $mapId = DB::transaction(function () use ($cells, $locationNames, $locationTexts): int {
            $parent = DB::table('locations')->where('id', self::PARENT_LOCATION)->lockForUpdate()->first();
            if ($parent === null || $parent->map_id === null) {
                throw new RuntimeException('Локация 2261 не найдена или не привязана к карте.');
            }
            if ($parent->down !== null && (int) $parent->down !== self::ENTRANCE) {
                throw new RuntimeException('Переход вниз из локации 2261 уже занят.');
            }

            $existing = DB::table('maps')->where('folder', self::FOLDER)->first();
            if ($existing !== null) {
                $locationCount = DB::table('locations')->where('map_id', $existing->id)
                    ->whereIn('id', array_keys($locationNames))->count();
                $entry = DB::table('locations')->where('id', self::ENTRANCE)->first();
                if ($existing->slug !== self::SLUG || (int) $existing->parent_id !== (int) $parent->map_id
                    || $locationCount !== count($locationNames) || (int) $entry?->up !== self::PARENT_LOCATION
                    || (int) $parent->down !== self::ENTRANCE) {
                    throw new RuntimeException('Найдена карта с несовместимыми данными импорта.');
                }

                return (int) $existing->id;
            }
            if (DB::table('maps')->where('slug', self::SLUG)->exists()) {
                throw new RuntimeException('Адрес карты уже занят.');
            }
            $occupied = DB::table('locations')->whereIn('id', array_keys($locationNames))->value('id');
            if ($occupied !== null) {
                throw new RuntimeException('ID локации уже занят: '.$occupied);
            }

            $now = now();
            $locations = [];
            foreach ($locationNames as $id => $name) {
                $locations[] = [
                    'id' => $id, 'map_id' => null, 'name' => $name,
                    'description' => json_encode($locationTexts[$id]['description'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            DB::table('locations')->insert($locations);
            $mapId = DB::table('maps')->insertGetId([
                'parent_id' => $parent->map_id, 'folder' => self::FOLDER, 'slug' => self::SLUG,
                'name' => json_encode(['ru' => 'Бездна Пепла', 'uk' => 'Безодня Попелу'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'resp_location_id' => self::ENTRANCE, 'has_gathering_field' => false,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            $directions = ['north' => [-1, 0], 'east' => [0, 1], 'south' => [1, 0], 'west' => [0, -1]];
            foreach ($cells as $rowIndex => $row) {
                foreach ($row as $columnIndex => [$id]) {
                    $links = ['map_id' => $mapId];
                    foreach ($directions as $direction => [$dr, $dc]) {
                        $links[$direction] = $cells[$rowIndex + $dr][$columnIndex + $dc][0] ?? null;
                    }
                    DB::table('locations')->where('id', $id)->update($links);
                }
            }
            DB::table('locations')->where('id', self::ENTRANCE)->update(['up' => self::PARENT_LOCATION]);
            DB::table('locations')->where('id', self::PARENT_LOCATION)->update(['down' => self::ENTRANCE, 'updated_at' => $now]);

            return $mapId;
        });

        $this->command?->info(sprintf('Бездна Пепла: карта №%d, %d локаций. Переход 2261 ↓ 2262 создан.', $mapId, count($locationNames)));
    }

    /** @return array<int, string> id => JSON названия */
    private function locationNames(array $cells): array
    {
        $names = [];
        foreach ($this->locationTexts($cells) as $id => $text) {
            $names[$id] = json_encode($text['name'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        return $names;
    }

    /** @return array<int, array{name: array<string, string>, description: array<string, string>}> */
    private function locationTexts(array $cells): array
    {
        $texts = require resource_path('data/maps/deep_halls_texts.php');
        $result = [];
        foreach ($cells as $row) {
            foreach ($row as [$id]) {
                $result[$id] = $texts[$id] ?? [
                    'name' => ['ru' => 'Бездна Пепла №'.$id, 'uk' => 'Безодня Попелу №'.$id],
                    'description' => ['ru' => '', 'uk' => ''],
                ];
            }
        }

        return $result;
    }
}
