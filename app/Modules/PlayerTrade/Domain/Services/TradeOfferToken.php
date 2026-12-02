<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Domain\Services;

use App\Modules\PlayerTrade\Infrastructure\Persistence\Models\PlayerTradeSession;

final class TradeOfferToken
{
    public static function for(PlayerTradeSession $trade): string
    {
        $offers = [];
        foreach (['initiator', 'target'] as $side) {
            $offer = $trade->{$side.'_offer'} ?? [];
            $items = array_map('intval', $offer['items'] ?? []);
            ksort($items, SORT_NUMERIC);
            $offers[$side] = ['items' => $items, 'money' => (int) ($offer['money'] ?? 0)];
        }

        return hash('sha256', json_encode([$trade->uuid, $offers], JSON_THROW_ON_ERROR));
    }
}
