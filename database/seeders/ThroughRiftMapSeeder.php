<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\MapGridImporter;
use Illuminate\Database\Seeder;

final class ThroughRiftMapSeeder extends Seeder
{
    public function run(MapGridImporter $importer): void
    {
        $cells = (require resource_path('data/maps/through_rift.php'))['cells'];
        $mapId = $importer->import(
            cells: $cells,
            folder: 'subcity/through_rift',
            slug: 'ThRift3062',
            mapName: ['ru' => 'Сквозной Разлом', 'uk' => 'Наскрізний Розлом'],
            entranceName: ['ru' => 'Вход в Сквозной Разлом', 'uk' => 'Вхід у Наскрізний Розлом'],
            parentLocation: 2072,
            parentDirection: 'north',
            entrance: 3062,
        );

        $this->command?->info(sprintf('Сквозной Разлом: карта №%d, %d локаций, переход 2072 ↔ 3062.', $mapId, count(array_merge(...array_values($cells)))));
    }
}
