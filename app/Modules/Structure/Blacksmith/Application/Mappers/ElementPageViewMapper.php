<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\Mappers;

use App\Modules\Backpack\Domain\Services\ItemTooltip\BackpackItemTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Blacksmith\Application\DTOs\ElementPageDTO;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionRules;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Support\Collection;

class ElementPageViewMapper
{
    public function __construct(
        private readonly ItemTooltipCollector $collector,
    ) {}

    /**
     * @param  Collection<int, mixed>  $items
     * @param  Collection<int, mixed>  $stones
     */
    public function map(Structure $blacksmith, Collection $items, Collection $stones): ElementPageDTO
    {
        $itemTooltipScript = $this->collector
            ->collectFrom(new BackpackItemTooltipStrategy($items))
            ->collectFrom(new BackpackItemTooltipStrategy($stones))
            ->renderScript();

        return new ElementPageDTO(
            blacksmith: $blacksmith,
            items: $items->map(fn ($slot): array => $this->item($slot->item))->values()->all(),
            stones: $stones->map(fn ($slot): array => [
                'id' => $slot->item->id,
                'name' => $slot->item->itemInfo->name,
                'image' => $slot->item->itemInfo->image,
                'count' => $slot->count,
                'element' => $this->element($slot->item->itemInfo->element),
            ])->values()->all(),
            itemTooltipScript: $itemTooltipScript,
            tooltips: $this->collector->all(),
        );
    }

    /** @return array<string, mixed> */
    private function item(Item $item): array
    {
        $isWeapon = $item->itemInfo->type === ShareItemType::WEAPON;
        $cap = ElementInfusionRules::capFor($item->itemInfo->type);
        $resists = $item->elementResists->sortByDesc('value')->map(fn ($resist): array => [
            ...$this->element($resist->element),
            'amount' => (int) $resist->value,
        ])->values()->all();
        $total = $isWeapon ? (int) $item->element_value : (int) $item->elementResists->sum('value');

        return [
            'id' => $item->id,
            'name' => $item->itemInfo->name,
            'image' => $item->itemInfo->image,
            'upgradeLevel' => $item->upgrade_lvl,
            'isWeapon' => $isWeapon,
            'element' => $isWeapon && $item->element !== null ? [...$this->element($item->element), 'amount' => $total] : null,
            'resists' => $isWeapon ? [] : $resists,
            'total' => $total,
            'cap' => $cap,
            'chance' => ElementInfusionRules::chance($total, $cap),
            'cost' => ElementInfusionRules::infuseCost($total),
            'resetCost' => ElementInfusionRules::resetCost($total),
        ];
    }

    /** @return array{value: string, label: string, color: string}|array{} */
    private function element(?Element $element): array
    {
        return $element === null ? [] : ['value' => $element->value, 'label' => $element->label(), 'color' => $element->color()];
    }
}
