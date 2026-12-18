<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Presentation\ViewData;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipStatsBuilder;

final class PlayerTradePagePayload
{
    public function state(array $data): array
    {
        return $data['state'] + ['inventory' => $data['inventory']->map(fn ($row): array => [
            'backpack_id' => (int) $row->id,
            'item_id' => (int) $row->item_id,
            'name' => $row->item->itemInfo->name,
            'image' => asset($row->item->itemInfo->image),
            'count' => (int) $row->count,
            'stackable' => (bool) $row->item->itemInfo->is_stackable,
            'socketIndicators' => ItemTooltipStatsBuilder::buildSocketIndicators($row->item),
            'runeIndicators' => ItemTooltipStatsBuilder::buildRuneIndicators($row->item),
        ])->values()->all()];
    }

    public function page(array $data): array
    {
        $uuid = $data['trade']->uuid;

        return [
            'uuid' => $uuid,
            'initialState' => $this->state($data),
            'urls' => [
                'state' => route('player-trade.state', ['uuid' => $uuid, 'full' => 1]),
                'offer' => route('player-trade.offer', $uuid),
                'confirm' => route('player-trade.confirm', $uuid),
                'cancel' => route('player-trade.cancel', $uuid),
                'tooltip' => route('player-trade.tooltip', ['uuid' => $uuid, 'item' => '__ITEM__']),
                'exit' => route('location'),
            ],
        ];
    }
}
