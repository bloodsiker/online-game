<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Mappers;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemContainerEntry;
use App\Modules\Share\Domain\Enums\ShareItemType;

final readonly class ItemContainerPageViewMapper
{
    public function __construct(private ItemTooltipCollector $tooltips) {}

    public function map(array $page): array
    {
        ['container' => $container, 'entries' => $entries, 'candidates' => $candidates] = $page;
        $items = $entries->pluck('item')->merge($candidates->pluck('item'));
        $types = collect($container->itemInfo->container_allowed_types)
            ->map(fn (string $type) => ShareItemType::tryFrom($type)?->label())->filter()->implode(', ');

        return [
            'name' => $container->getName(),
            'capacity' => __('item-container.capacity', ['used' => $entries->count(), 'total' => $container->itemInfo->container_capacity]),
            'allowed' => __('item-container.allowed', ['types' => $types]),
            'panels' => [
                'contents' => [
                    'title' => __('item-container.contents'),
                    'button' => __('item-container.withdraw'),
                    'empty' => __('item-container.empty'),
                    'items' => $entries->map(fn (ItemContainerEntry $entry) => $this->itemRow(
                        row: $entry,
                        actionUrl: route('items.container.withdraw', ['id' => $container->id, 'itemId' => $entry->item_id]),
                    ))->values()->all(),
                ],
                'backpack' => [
                    'title' => __('item-container.backpack'),
                    'button' => __('item-container.deposit'),
                    'empty' => __($container->expires_at ? 'item-container.temporary_container' : 'item-container.no_candidates'),
                    'items' => $candidates->map(fn (Backpack $candidate) => $this->itemRow(
                        row: $candidate,
                        actionUrl: route('items.container.deposit', $container->id),
                    ))->values()->all(),
                ],
            ],
            'tooltips' => $this->tooltips->collectFrom(new ItemModelTooltipStrategy($items))->all(),
        ];
    }

    private function itemRow(Backpack|ItemContainerEntry $row, string $actionUrl): array
    {
        $item = $row->item;
        $name = $item->getNameWithTreasureTerritory();

        return [
            'id' => $item->id,
            'name' => $name,
            'count' => (int) $row->count,
            'image' => $item->itemInfo->image,
            'infoUrl' => route('items.info', $item->id),
            'actionUrl' => $actionUrl,
            'quantityLabel' => __('item-container.quantity', ['name' => $name]),
        ];
    }
}
