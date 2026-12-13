<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Support\MapGridImporter;
use Illuminate\Database\Seeder;

final class TwilightBogMapSeeder extends Seeder
{
    public function run(MapGridImporter $importer): void
    {
        $cells = (require resource_path('data/maps/twilight_bog.php'))['cells'];
        $mapId = $importer->import(
            cells: $cells,
            folder: 'subcity/twilight_bog',
            slug: 'TwBog2435X',
            mapName: ['ru' => 'Сумрачная Трясина', 'uk' => 'Сутінкова Трясовина'],
            entranceName: ['ru' => 'Вход в Сумрачную Трясину', 'uk' => 'Вхід у Сутінкову Трясовину'],
            parentLocation: 1684,
            parentDirection: 'south',
            entrance: 2435,
        );

        $this->command?->info(sprintf('Сумрачная Трясина: карта №%d, %d локаций, переход 1684 ↔ 2435.', $mapId, count(array_merge(...array_values($cells)))));
    }
}
