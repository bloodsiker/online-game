<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\MapGridImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Катакомбы Застывшего Пепла: два этажа под Долиной Застывших Огней.
 * Спуск: 3410 «Остывший Угол» ↓ 3425 (1 этаж), 3710 ↓ 3741 (2 этаж).
 */
final class EmberCatacombsMapSeeder extends Seeder
{
    public function run(MapGridImporter $importer): void
    {
        $upper = $this->importFloor(
            importer: $importer,
            file: 'ember_catacombs.php',
            folder: 'subcity/ember_catacombs',
            slug: 'EmbCat3425',
            mapName: ['ru' => 'Катакомбы Застывшего Пепла', 'uk' => "Катакомби Застиглого Попелу"],
            parentLocation: 3410,
            entrance: 3425,
        );
        $lower = $this->importFloor(
            importer: $importer,
            file: 'ember_catacombs_lower.php',
            folder: 'subcity/ember_catacombs_lower',
            slug: 'EmbLow3741',
            mapName: ['ru' => 'Нижние Катакомбы Застывшего Пепла', 'uk' => "Нижні Катакомби Застиглого Попелу"],
            parentLocation: 3710,
            entrance: 3741,
        );

        $this->command?->info(sprintf('Катакомбы Застывшего Пепла: карты №%d и №%d, переходы 3410 ↓ 3425 и 3710 ↓ 3741.', $upper, $lower));
    }

    /** @param array<string, string> $mapName */
    private function importFloor(
        MapGridImporter $importer,
        string $file,
        string $folder,
        string $slug,
        array $mapName,
        int $parentLocation,
        int $entrance,
    ): int {
        $data = require resource_path('data/maps/'.$file);
        $mapId = $importer->import(
            cells: $data['cells'],
            folder: $folder,
            slug: $slug,
            mapName: $mapName,
            entranceName: $data['names'][$entrance],
            parentLocation: $parentLocation,
            parentDirection: 'down',
            entrance: $entrance,
        );

        DB::transaction(static function () use ($data, $mapId): void {
            foreach ($data['names'] as $locationId => $name) {
                DB::table('locations')
                    ->where('id', $locationId)
                    ->where('map_id', $mapId)
                    ->update(['name' => json_encode($name, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            }
        });

        return $mapId;
    }
}
