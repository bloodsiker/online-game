<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Mappers;

use App\Modules\Item\Application\DTOs\ItemLocationEntryDTO;
use App\Modules\Item\Application\DTOs\PickupItemsPageDTO;
use App\Modules\Item\Domain\Enums\LocationItemInteractionType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use Illuminate\Support\Collection;

class PickupItemsPageViewMapper
{
    public function map(Collection $items, string $message, int $money, array $tooltips = [], bool $messageModal = false): PickupItemsPageDTO
    {
        return new PickupItemsPageDTO(
            count: $items->count(),
            items: $items->map(
                static function ($item): ItemLocationEntryDTO {
                    $isChest = $item->item->itemInfo->type === ShareItemType::CHEST;
                    $mustBePickedUp = $isChest
                        && $item->interaction_type === LocationItemInteractionType::PICKUP;
                    $requiresLockpicking = $isChest
                        && ! $mustBePickedUp
                        && ! $item->item->is_open
                        && ($item->item->itemInfo->lockConfig?->lock_required_skill ?? 0) > 0;

                    return new ItemLocationEntryDTO(
                        image: (string) $item->item->itemInfo->image,
                        name: (string) $item->item->getName(),
                        count: (int) $item->count,
                        actionLabel: $isChest && ! $mustBePickedUp
                            ? ($item->item->is_open ? 'Заглянуть' : 'Открыть')
                            : 'Поднять',
                        actionUrl: $isChest && ! $mustBePickedUp
                            ? ($item->item->is_open
                                ? route('items.view_chest', ['id' => $item->item->id])
                                : route('items.open_chest', ['id' => $item->item->id]))
                            : route('items.pick_up', ['id' => $item->item->id]),
                        lockpickingUrl: $requiresLockpicking
                            ? route('items.lockpick.show', ['id' => $item->item->id, 'modal' => 1])
                            : null,
                        rarityColor: $item->item->itemInfo->rarity?->color(),
                        itemId: (int) $item->item->id,
                        worldEventRunId: $item->world_event_run_id === null ? null : (int) $item->world_event_run_id,
                        shareItemId: (int) $item->item->share_item_id,
                    );
                }
            )->all(),
            message: $message,
            money: $money,
            locationUrl: route('location'),
            backpackUrl: route('backpack'),
            tooltips: $tooltips,
            messageModal: $messageModal,
        );
    }
}
