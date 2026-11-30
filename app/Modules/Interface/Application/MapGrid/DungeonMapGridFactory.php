<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\MapGrid;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonGate;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Сетка подземелья игрока: раскладка обходом в ширину от первой локации по связям сторон. */
final class DungeonMapGridFactory
{
    private const MIN_COLUMNS = 17;

    private const OFFSETS = ['east' => [1, 0], 'west' => [-1, 0], 'north' => [0, -1], 'south' => [0, 1]];

    public function make(?User $user): ?MapGrid
    {
        $dungeonId = $user?->currentLocation?->dungeon_id;
        $dungeon = $dungeonId ? Dungeon::find($dungeonId) : null;
        if ($dungeon === null || ! $dungeon->first_location_id) {
            return null;
        }

        $locations = Location::where('dungeon_id', $dungeon->id)->get()->keyBy('id');
        $gated = DungeonGate::where('dungeon_id', $dungeon->id)->get()
            ->mapWithKeys(static fn (DungeonGate $gate): array => [$gate->from_location_id.'-'.$gate->to_location_id => true])
            ->all();

        $positions = [];
        $queue = [[(int) $dungeon->first_location_id, 0, 0]];
        while ($queue !== []) {
            [$id, $column, $row] = array_shift($queue);
            if (isset($positions[$id])) {
                continue;
            }
            $positions[$id] = [$column, $row];
            $location = $locations[$id] ?? null;
            foreach (self::OFFSETS as $side => [$dc, $dr]) {
                $next = (int) ($location?->{$side} ?? 0);
                if ($next && ! isset($positions[$next]) && isset($locations[$next])) {
                    $queue[] = [$next, $column + $dc, $row + $dr];
                }
            }
        }

        $minColumn = min(array_column($positions, 0));
        $minRow = min(array_column($positions, 1));
        $width = max(array_column($positions, 0)) - $minColumn + 1;
        $height = max(array_column($positions, 1)) - $minRow + 1;
        $columns = max(self::MIN_COLUMNS, $width);
        $leftPad = intdiv($columns - $width, 2);

        $rows = array_fill(0, $height, array_fill(0, $columns, null));
        foreach ($positions as $id => [$column, $row]) {
            $rows[$row - $minRow][$column - $minColumn + $leftPad] = $this->cell($id, $locations[$id] ?? null, $dungeon, $gated);
        }

        return new MapGrid(width: $columns * 49, columns: $columns, rows: $rows, areaColors: ['1' => 'rgba(255, 247, 205, 0.6)']);
    }

    /** @param  array<string, bool>  $gated */
    private function cell(int $id, ?Location $location, Dungeon $dungeon, array $gated): MapGridCell
    {
        // В подземелье класс стороны ставится там, где есть проход (так было на старой карте).
        $borders = implode(' ', array_keys(array_filter([
            'bt' => $location?->north, 'bb' => $location?->south, 'bl' => $location?->west, 'br' => $location?->east,
        ])));
        $isExit = (int) $dungeon->exit_location_id === $id;
        $hasGate = $location !== null && (
            ($location->east && isset($gated[$id.'-'.$location->east]))
            || ($location->south && isset($gated[$id.'-'.$location->south]))
            || ($location->north && isset($gated[$location->north.'-'.$id]))
            || ($location->west && isset($gated[$location->west.'-'.$id]))
        );
        $tags = array_keys(array_filter([
            __('Ворота') => $hasGate,
            __('Выход') => $isExit,
            __('Босс') => $location !== null && $location->count_monster >= 4 && ! $isExit,
        ]));
        $label = trim(($location->name ?? '').' '.implode(' ', array_map(static fn (string $tag): string => "[{$tag}]", $tags)));

        return new MapGridCell(
            locationId: $id,
            borders: $borders,
            area: '1',
            label: $label === '' ? null : $label,
            neighbours: array_filter([
                'north' => $location?->north, 'south' => $location?->south, 'west' => $location?->west, 'east' => $location?->east,
            ]),
        );
    }
}
