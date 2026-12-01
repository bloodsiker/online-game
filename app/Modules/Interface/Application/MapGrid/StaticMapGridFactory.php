<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\MapGrid;

/**
 * Сетка нарисованной карты из resources/data/maps (реестр registry.php: папка карты → файл).
 * Формат клетки: [id, стены, область?, доп?]; доп: label, exit [сторона, slug, локация] или [сторона, href],
 * level [up|down, slug, локация, before|after], class, colspan, rowspan.
 */
final class StaticMapGridFactory
{
    private const CELL_SIZE = 48;

    public function supports(string $folder): bool
    {
        return array_key_exists($folder, $this->registry());
    }

    public function make(string $folder): MapGrid
    {
        $data = require resource_path('data/maps/'.$this->registry()[$folder]);
        $firstRow = (int) ($data['first_row'] ?? 0);
        $firstColumn = (int) ($data['first_column'] ?? 0);
        $lastRow = (int) $data['rows'];
        $lastColumn = (int) $data['columns'];
        $columns = $lastColumn - $firstColumn;
        $defaultArea = (string) ($data['default_area'] ?? array_key_first($data['areas']));
        $entries = [];
        foreach ($data['entries'] ?? [] as [$locationId, $direction, $slug, $targetId]) {
            $entries[(int) $locationId] = [$direction, map_transition_url($slug, (int) $targetId)];
        }

        $covered = [];
        $rows = [];
        $emptyAreas = [];
        for ($row = $firstRow; $row < $lastRow; $row++) {
            $line = [];
            $emptyAreaLine = [];
            for ($column = $firstColumn; $column < $lastColumn; $column++) {
                if (isset($covered[$row][$column])) {
                    continue;
                }
                $raw = $data['cells'][$row][$column] ?? null;
                $cell = $raw === null ? null : $this->cell($raw, $defaultArea, $entries);
                for ($r = 0; $r < ($cell?->rowspan ?? 1); $r++) {
                    for ($c = 0; $c < ($cell?->colspan ?? 1); $c++) {
                        $covered[$row + $r][$column + $c] = true;
                    }
                }
                $line[] = $cell;
                $emptyAreaLine[] = $cell === null ? ($data['empty_areas'][$row][$column] ?? null) : null;
            }
            $rows[] = $line;
            $emptyAreas[] = $emptyAreaLine;
        }

        return new MapGrid(
            width: (int) ($data['width'] ?? ($columns * self::CELL_SIZE) + ($columns + 1) + 2),
            columns: $columns,
            rows: $rows,
            areaColors: array_map(static fn (array $area): string => (string) ($area['color'] ?? 'rgba(210, 240, 185, 0.6)'), $data['areas']),
            emptyAreas: $emptyAreas,
        );
    }

    /**
     * @param  list<mixed>  $raw
     * @param  array<int, array{0: string, 1: string}>  $entries
     */
    private function cell(array $raw, string $defaultArea, array $entries): MapGridCell
    {
        $locationId = (int) $raw[0];
        $extras = $raw[3] ?? [];
        $exit = $extras['exit'] ?? null;
        $exit = match (true) {
            $exit === null => $entries[$locationId] ?? null,
            count($exit) === 3 => [$exit[0], map_transition_url($exit[1], (int) $exit[2])],
            default => $exit,
        };
        $level = $extras['level'] ?? null;

        return new MapGridCell(
            locationId: $locationId,
            borders: (string) $raw[1],
            area: (string) ($raw[2] ?? $defaultArea),
            label: isset($extras['label']) ? __($extras['label']) : null,
            exitDirection: $exit[0] ?? null,
            exitHref: $exit[1] ?? null,
            levelDirection: $level[0] ?? null,
            levelHref: $level === null ? null : map_transition_url($level[1], (int) $level[2]),
            levelBeforeNumber: ($level[3] ?? 'before') === 'before',
            extraClass: (string) ($extras['class'] ?? ''),
            colspan: (int) ($extras['colspan'] ?? 1),
            rowspan: (int) ($extras['rowspan'] ?? 1),
        );
    }

    /** @return array<string, string> */
    private function registry(): array
    {
        static $registry = null;

        return $registry ??= require resource_path('data/maps/registry.php');
    }
}
