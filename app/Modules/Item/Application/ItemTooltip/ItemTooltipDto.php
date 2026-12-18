<?php

namespace App\Modules\Item\Application\ItemTooltip;

final class ItemTooltipDto
{
    public function __construct(
        public int|string $id,
        public string $title,
        public string $color,
        public string $image,
        public string $kind,
        public string $price,
        public string $diamond,
        public array $lev,
        public array $skills,
        public string $desc,
        public bool $store,
        public bool $nogive,
        public bool $noweight,
        public bool $nosell,
        public array $stats = [],        // характеристики предмета: [{title, value}]
        public array $requirements = [], // требования для надевания: [{title, value}]
        public array $gems = [],         // установленные камни: [{title, value}]
        public array $runes = [],        // установленные руны: [{title, value}]
        public ?int $remainingUses = null,
        public array $specialInfo = [],
        public array $socketIndicators = [],
        public array $runeIndicators = [],
    ) {}

    public function toArray(): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'color' => $this->color,
            'image' => $this->image,
            'kind' => $this->kind,
            'price' => $this->price,
            'diamond' => $this->diamond,
            'lev' => $this->lev,
            'stats' => $this->stats,
            'skills' => $this->skills,
            'store' => $this->store,
            'nogive' => $this->nogive ? __('Предмет нельзя передать!') : '',
            'noweight' => $this->noweight ? __('Предмет не занимает места в рюкзаке') : '',
            'nosell' => $this->nosell ? __('Предмет нельзя сдать в скупку') : '',
            'desc' => $this->desc,
            'requirements' => $this->requirements,
            'gems' => $this->gems,
            'runes' => $this->runes,
            'remainingUses' => $this->remainingUses,
            'specialInfo' => $this->specialInfo,
            'socketIndicators' => $this->socketIndicators,
            'runeIndicators' => $this->runeIndicators,
        ];
    }
}
