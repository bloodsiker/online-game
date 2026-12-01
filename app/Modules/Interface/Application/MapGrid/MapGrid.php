<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\MapGrid;

/**
 * Сетка карты для Blade (публичные /map) и Vue (боковой фрейм /on-map).
 * rows — строки таблицы; в строке клетки слева направо, null — пустая клетка.
 * Клетки, накрытые colspan/rowspan соседа, в строку не попадают.
 */
final readonly class MapGrid
{
    public const DIRECTION_ARROWS = ['north' => '↑', 'south' => '↓', 'west' => '←', 'east' => '→'];

    /**
     * @param  list<list<?MapGridCell>>  $rows
     * @param  array<string, string>  $areaColors
     * @param  list<list<?string>>  $emptyAreas
     */
    public function __construct(
        public int $width,
        public int $columns,
        public array $rows,
        public array $areaColors,
        public array $emptyAreas = [],
    ) {}

    public function hasLocation(int $locationId): bool
    {
        foreach ($this->rows as $row) {
            foreach ($row as $cell) {
                if ($cell?->locationId === $locationId) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'width' => $this->width,
            'columns' => $this->columns,
            'areas' => $this->areaColors,
            'emptyAreas' => $this->emptyAreas,
            'rows' => array_map(
                static fn (array $row): array => array_map(static fn (?MapGridCell $cell): ?array => $cell?->toArray(), $row),
                $this->rows,
            ),
        ];
    }
}
