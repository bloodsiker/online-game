<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\ViewData;

use App\Modules\Item\Application\DTOs\ItemLocationEntryDTO;
use App\Modules\Item\Application\DTOs\PickupItemsPageDTO;
use App\Modules\Location\Application\DTOs\TakeItemsPageDTO;
use App\Modules\Location\Application\DTOs\TakeLocationItemDTO;

final class LocationLoot
{
    public static function fromPage(TakeItemsPageDTO|PickupItemsPageDTO $page): array
    {
        return [
            'count' => $page->count,
            'items' => array_map(self::item(...), $page->items),
            'locationUrl' => $page->locationUrl ?? $page->backUrl,
            'backpackUrl' => $page->backpackUrl ?? null,
            'refreshUrl' => route('take_items'),
            'message' => $page->message ?? '',
            'messageModal' => $page instanceof PickupItemsPageDTO && $page->messageModal,
            'money' => $page->money ?? null,
            'tooltips' => $page->tooltips,
        ];
    }

    private static function item(TakeLocationItemDTO|ItemLocationEntryDTO $item): array
    {
        $action = match (true) {
            $item->lockpickingUrl !== null => 'lockpick',
            $item->actionLabel === 'Заглянуть' => 'view',
            $item->actionLabel === 'Открыть' => 'open',
            default => 'pickup',
        };

        return [
            'name' => $item->name,
            'image' => $item->image,
            'quantity' => $item->count,
            'color' => $item->rarityColor,
            'shareItemId' => $item->shareItemId,
            'itemId' => $item->itemId,
            'infoUrl' => $item->infoUrl ?? ($item->shareItemId !== null
                ? route('items.info.share', ['id' => $item->shareItemId])
                : null),
            'action' => $action,
            'actionLabel' => __($item->actionLabel),
            'actionUrl' => $item->lockpickingUrl ?? $item->actionUrl,
        ];
    }
}
