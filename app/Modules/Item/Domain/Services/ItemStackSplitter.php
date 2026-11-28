<?php

declare(strict_types=1);

namespace App\Modules\Item\Domain\Services;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Share\Domain\Enums\ShareItemType;

final class ItemStackSplitter
{
    public static function copy(Item $item): Item
    {
        $copy = $item->replicate()->setRelations([]);
        $copy->save();
        foreach (['gems' => 'socket_count', 'runes' => 'rune_slot_count'] as $relation => $countField) {
            if ((int) $item->$countField > 0) {
                foreach ($item->$relation()->without($relation === 'gems' ? 'gemInfo' : 'runeInfo')->get() as $attachment) {
                    $attachmentCopy = $attachment->replicate();
                    $attachmentCopy->item_id = $copy->id;
                    $attachmentCopy->save();
                }
            }
        }
        if ($item->itemInfo->type === ShareItemType::TREASURE_MAP && $item->treasureHunt !== null) {
            $hunt = $item->treasureHunt->replicate();
            $hunt->map_item_id = $copy->id;
            $hunt->forceFill(self::stoppedTreasureSearch())->save();
        }

        return $copy;
    }

    public static function stoppedTreasureSearch(): array
    {
        return ['search_token' => null, 'started_at' => null, 'completes_at' => null, 'expires_at' => null, 'chance_snapshot' => null];
    }
}
