<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\MapGrid;

/** Клетка карты: локация, стены, область и необязательные подпись/переходы. */
final readonly class MapGridCell
{
    public function __construct(
        public int $locationId,
        public string $borders,
        public string $area,
        public ?string $label = null,
        public ?string $exitDirection = null,
        public ?string $exitHref = null,
        public ?string $levelDirection = null,
        public ?string $levelHref = null,
        public bool $levelBeforeNumber = true,
        public string $extraClass = '',
        public int $colspan = 1,
        public int $rowspan = 1,
        /** Подземелье: стрелки на соседние клетки этой же карты, сторона → id локации. @var array<string, int> */
        public array $neighbours = [],
    ) {}

    /** @return array<string, int|string|bool|null> */
    public function toArray(): array
    {
        return [
            'id' => $this->locationId,
            'borders' => $this->borders,
            'area' => $this->area,
            'label' => $this->label,
            'exit' => $this->exitDirection === null ? null : ['direction' => $this->exitDirection, 'href' => $this->exitHref],
            'level' => $this->levelDirection === null ? null : [
                'direction' => $this->levelDirection, 'href' => $this->levelHref, 'before' => $this->levelBeforeNumber,
            ],
            'class' => $this->extraClass,
            'colspan' => $this->colspan,
            'rowspan' => $this->rowspan,
            'neighbours' => (object) $this->neighbours,
        ];
    }
}
