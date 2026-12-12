<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class UndergroundPassagesMapSeeder extends Seeder
{
    public function run(): void
    {
        $grid = require resource_path('data/maps/underground_passages.php');
        $folder = 'subcity/underground_passages';
        DB::transaction(function () use ($grid, $folder): void {
            $parent = DB::table('locations')->where('id', 2073)->lockForUpdate()->first();
            if ($parent === null || $parent->map_id === null || ($parent->down !== null && (int) $parent->down !== 2083)) {
                throw new RuntimeException('Локация 2073 отсутствует или её переход вниз уже занят.');
            }
            $map = DB::table('maps')->where('folder', $folder)->first();
            $ids = [];
            foreach ($grid['cells'] as $row) {
                foreach ($row as $cell) {
                    $ids[] = $cell[0];
                }
            }
            foreach (DB::table('locations')->whereIn('id', $ids)->get() as $existing) {
                if ($map === null || (int) $existing->map_id !== (int) $map->id) {
                    throw new RuntimeException('ID локации уже занят: '.$existing->id);
                }
            }
            $now = now();
            if ($map === null) {
                if (DB::table('maps')->where('slug', 'i6PxvtbuoD')->exists()) {
                    throw new RuntimeException('Slug i6PxvtbuoD уже занят.');
                }
                DB::table('locations')->insert([
                    'id' => 2083, 'map_id' => null,
                    'name' => json_encode(['ru' => 'Вход в подземные ходы', 'uk' => 'Вхід у підземні ходи'], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $mapId = DB::table('maps')->insertGetId([
                    'parent_id' => $parent->map_id,
                    'name' => json_encode(['ru' => 'Тёмные Своды', 'uk' => 'Темні Склепіння'], JSON_UNESCAPED_UNICODE),
                    'folder' => $folder, 'slug' => 'i6PxvtbuoD',
                    'resp_location_id' => 2083, 'has_gathering_field' => false,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                $mapId = $map->id;
            }
            $directions = ['north' => [-1, 0], 'east' => [0, 1], 'south' => [1, 0], 'west' => [0, -1]];
            foreach ($grid['cells'] as $r => $row) {
                foreach ($row as $c => $cell) {
                    $id = $cell[0];
                    DB::table('locations')->insertOrIgnore([
                        'id' => $id, 'map_id' => $mapId,
                        'name' => json_encode(['ru' => 'Подземный ход №'.$id, 'uk' => 'Підземний хід №'.$id], JSON_UNESCAPED_UNICODE),
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
            foreach ($grid['cells'] as $r => $row) {
                foreach ($row as $c => $cell) {
                    $links = ['map_id' => $mapId, 'updated_at' => $now];
                    foreach ($directions as $direction => [$dr, $dc]) {
                        $links[$direction] = $grid['cells'][$r + $dr][$c + $dc][0] ?? null;
                    }
                    if ($cell[0] === 2083) {
                        $links['up'] = 2073;
                    }
                    DB::table('locations')->where('id', $cell[0])->update($links);
                }
            }
            DB::table('locations')->where('id', 2073)->update(['down' => 2083, 'updated_at' => $now]);
        });
        $this->command?->info('Подземные ходы: 179 локаций, ID 2083–2261. Переход 2073 ↓ 2083 создан.');
    }
}
