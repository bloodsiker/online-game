<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\MapGridImporter;
use Illuminate\Database\Seeder;

final class WitchPoolMapSeeder extends Seeder
{
    public function run(MapGridImporter $importer): void
    {
        $cells = (require resource_path('data/maps/witch_pool.php'))['cells'];
        $mapId = $importer->import(
            cells: $cells,
            folder: 'subcity/witch_pool',
            slug: 'WtPool2607',
            mapName: ['ru' => 'Омут Ведьмы', 'uk' => 'Вир Відьми'],
            entranceName: ['ru' => 'Вход в Омут Ведьмы', 'uk' => 'Вхід у Вир Відьми'],
            parentLocation: 2594,
            parentDirection: 'east',
            entrance: 2607,
        );

        $this->command?->info(sprintf('Омут Ведьмы: карта №%d, %d локаций, переход 2594 ↔ 2607.', $mapId, count(array_merge(...array_values($cells)))));
    }
}
