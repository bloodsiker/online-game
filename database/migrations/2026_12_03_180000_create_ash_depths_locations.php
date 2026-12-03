<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $layout = require resource_path('data/maps/ash_depths.php');
        DB::transaction(function () use ($layout): void {
            $map = DB::table('maps')->where('id', 17)->lockForUpdate()->first();
            $entrance = DB::table('locations')->where('id', 1699)->lockForUpdate()->first();
            if ($map === null || $map->folder !== 'subcity/ash_depths' || $map->slug !== 'gB2ZCmgTJl') {
                throw new RuntimeException('Карта №17 не соответствует Пепельным Глубинам.');
            }
            if ($entrance === null || (int) $entrance->map_id !== 16 || $entrance->north !== null) {
                throw new RuntimeException('Нельзя заменить существующий северный переход локации 1699.');
            }
            if (DB::table('locations')->where('map_id', 17)->exists()
                || DB::table('locations')->whereBetween('id', [1761, 2073])->exists()) {
                throw new RuntimeException('Локации карты №17 или диапазон 1761–2073 уже заняты. Запись отменена.');
            }
            $rows = [];
            foreach ($layout['cells'] as $row => $columns) {
                foreach ($columns as $column => [$id, $borders]) {
                    $rows[] = [
                        'id' => $id, 'map_id' => 17,
                        'name' => json_encode(['ru' => 'Пепельные Глубины', 'uk' => 'Попелясті Глибини'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'description' => null, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
            if (count($rows) !== 313) {
                throw new RuntimeException('Схема Пепельных Глубин должна содержать 313 клеток.');
            }
            // First insert all rows with null exits, then resolve self-referencing foreign keys.
            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('locations')->insert($chunk);
            }
            $directions = ['north' => [-1, 0, 'bt', 'bb'], 'east' => [0, 1, 'br', 'bl'], 'south' => [1, 0, 'bb', 'bt'], 'west' => [0, -1, 'bl', 'br']];
            foreach ($layout['cells'] as $row => $columns) {
                foreach ($columns as $column => [$id, $borders]) {
                    $links = ['north' => null, 'east' => null, 'south' => null, 'west' => null];
                    foreach ($directions as $direction => [$dr, $dc, $wall, $oppositeWall]) {
                        $neighbour = $layout['cells'][$row + $dr][$column + $dc] ?? null;
                        if ($neighbour !== null && ! in_array($wall, explode(' ', $borders), true)
                            && ! in_array($oppositeWall, explode(' ', $neighbour[1]), true)) {
                            $links[$direction] = $neighbour[0];
                        }
                    }
                    if ($id === 1761) {
                        $links['south'] = 1699;
                    }
                    DB::table('locations')->where('id', $id)->update($links);
                }
            }
            DB::table('locations')->where('id', 1699)->update(['north' => 1761]);
        }, attempts: 3);
    }

    public function down(): void
    {
        throw new LogicException('Контентная миграция: автоматическое удаление локаций запрещено. Откат требует отдельного плана переноса игроков и объектов.');
    }
};
