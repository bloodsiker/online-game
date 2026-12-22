<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemTooltip\Strategy;

use App\Modules\Item\Application\ItemTooltip\BookSpellInfo;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipDto;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipPriceFormatter;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipRelationLoader;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipStatsBuilder;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Share\Domain\Enums\ShareItemType;

final class ItemModelTooltipStrategy implements ItemTooltipStrategyInterface
{
    /**
     * @param  iterable<int, Item>  $items
     */
    public function __construct(
        private readonly iterable $items,
        private readonly string $idPrefix = '',
    ) {}

    public function collect(ItemTooltipCollector $collector): void
    {
        $items = ItemTooltipRelationLoader::load($this->items, [
            'itemInfo.stats',
            'itemInfo.effects',
            'itemInfo.useLimit',
            'itemInfo.requirements.skill',
            'itemInfo.lockpickConfig',
            'gems.gemInfo',
            'runes.runeInfo',
            'elementResists',
        ]);
        BookSpellInfo::preload($items->pluck('itemInfo'));

        foreach ($items as $item) {
            $itemInfo = $item->itemInfo;
            $upgradeLvl = $item->upgrade_lvl ?? 0;
            $title = $upgradeLvl > 0
                ? sprintf('%s <span style="color:#2255aa;font-weight:bold;">+%d</span>', $itemInfo->name, $upgradeLvl)
                : $itemInfo->name;
            if ($itemInfo->type === ShareItemType::TREASURE_MAP) {
                $title = $item->getName();
            }

            $collector->add(new ItemTooltipDto(
                id: $this->idPrefix === '' ? $item->id : $this->idPrefix.$item->id,
                title: $title,
                color: $itemInfo->rarity->color(),
                image: $itemInfo->image,
                kind: $itemInfo->getTypeName(),
                price: ItemTooltipPriceFormatter::money((int) $itemInfo->price),
                diamond: '',
                lev: ['title' => __(' Уровень '), 'value' => '1'],
                skills: [],
                desc: $item->getDescription(),
                store: false,
                nogive: ! $itemInfo->is_give,
                noweight: ! $itemInfo->is_weight,
                nosell: ! $itemInfo->is_sell,
                stats: [...ItemTooltipStatsBuilder::buildForTooltip($itemInfo, $upgradeLvl), ...ItemTooltipStatsBuilder::buildElements($item)],
                requirements: ItemTooltipStatsBuilder::buildRequirements($itemInfo),
                gems: ItemTooltipStatsBuilder::buildGems($item),
                socketIndicators: ItemTooltipStatsBuilder::buildSocketIndicators($item),
                runeIndicators: ItemTooltipStatsBuilder::buildRuneIndicators($item),
                runes: ItemTooltipStatsBuilder::buildRunes($item),
                remainingUses: $item->remainingUses(),
                specialInfo: array_merge(ItemTooltipStatsBuilder::buildSpecialInfo($itemInfo), ItemTooltipStatsBuilder::buildQuiverContents($item), $item->expiryTooltipInfo()),
            ));
        }
    }
}
