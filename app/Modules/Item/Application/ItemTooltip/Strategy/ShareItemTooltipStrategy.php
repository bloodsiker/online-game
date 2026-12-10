<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemTooltip\Strategy;

use App\Modules\Item\Application\ItemTooltip\BookSpellInfo;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipDto;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipPriceFormatter;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipRelationLoader;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipStatsBuilder;

class ShareItemTooltipStrategy implements ItemTooltipStrategyInterface
{
    public function __construct(
        private readonly iterable $items,
        private readonly string $idPrefix = '',
    ) {}

    public function collect(ItemTooltipCollector $collector): void
    {
        $shareItems = ItemTooltipRelationLoader::load($this->items, [
            'stats',
            'effects',
            'useLimit',
            'requirements.skill',
            'lockpickConfig',
        ]);
        BookSpellInfo::preload($shareItems);

        foreach ($shareItems as $shareItem) {
            $collector->add(new ItemTooltipDto(
                id: $this->idPrefix === '' ? $shareItem->id : $this->idPrefix.$shareItem->id,
                title: $shareItem->name,
                color: $shareItem->rarity->color(),
                image: $shareItem->image,
                kind: $shareItem->getTypeName(),
                // Тот же формат базовых данных, что у предмета из рюкзака.
                // Это шаблон предмета, поэтому у него нет только свойств
                // конкретного экземпляра: заточки, камней и рун.
                price: ItemTooltipPriceFormatter::money((int) $shareItem->price),
                diamond: '',
                lev: ['title' => __(' Уровень '), 'value' => '1'],
                skills: [],
                desc: $shareItem->description ?? '',
                store: false,
                nogive: ! $shareItem->is_give,
                noweight: ! $shareItem->is_weight,
                nosell: ! $shareItem->is_sell,
                stats: ItemTooltipStatsBuilder::buildForTooltip($shareItem),
                requirements: ItemTooltipStatsBuilder::buildRequirements($shareItem),
                gems: [],
                runes: [],
                remainingUses: (int) $shareItem->count_use > 0 ? (int) $shareItem->count_use : null,
                specialInfo: ItemTooltipStatsBuilder::buildSpecialInfo($shareItem),
            ));
        }
    }
}
