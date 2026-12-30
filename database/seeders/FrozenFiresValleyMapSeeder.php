<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\MapGridImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class FrozenFiresValleyMapSeeder extends Seeder
{
    public function run(MapGridImporter $importer): void
    {
        $data = require resource_path('data/maps/frozen_fires.php');
        $mapId = $importer->import(
            cells: $data['cells'],
            folder: 'subcity/frozen_fires',
            slug: 'FrzVal3181',
            mapName: ['ru' => 'Долина Застывших Огней', 'uk' => 'Долина Застиглих Вогнів'],
            entranceName: $data['names'][3181],
            parentLocation: 3171,
            parentDirection: 'north',
            entrance: 3181,
        );

        DB::transaction(static function () use ($data, $mapId): void {
            foreach ($data['names'] as $locationId => $name) {
                DB::table('locations')
                    ->where('id', $locationId)
                    ->where('map_id', $mapId)
                    ->update(['name' => json_encode($name, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }
        });

        $this->command?->info(sprintf('Долина Застывших Огней: карта №%d, %d локаций, переход 3171 ↔ 3181.', $mapId, count($data['names'])));
    }
}
