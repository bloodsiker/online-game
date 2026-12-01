<?php

declare(strict_types=1);

namespace App\Modules\Trade\Presentation\ViewData;

final class TradePagePayload
{
    public function build(array $page, string $tab): array
    {
        $post = $page['post'];
        $buying = $tab === 'purchase';
        $entries = $buying ? $page['goods'] : $page['offers'];
        $items = [];

        foreach ($entries as $entry) {
            $item = $page['items']->get($entry->share_item_id);
            $owned = (int) ($page['counts'][$entry->share_item_id] ?? 0);

            if ($item === null || (! $buying && $owned === 0)) {
                continue;
            }

            $price = (int) ($buying ? $entry->base_price : $entry->sale_price);
            $available = $buying ? (int) $entry->stock->current_quantity : $owned;
            $limit = $buying ? min(
                $available,
                max(0, $page['capacity'] - $page['cargoCount']),
                $price > 0 ? intdiv($page['money'], $price) : $available,
            ) : $available;
            $hasSkill = ! $buying || $page['level'] >= $entry->required_skill_lvl;
            $canTrade = $page['licensed'] && $limit > 0 && $hasSkill;

            $items[] = [
                'goodId' => (int) ($buying ? $entry->id : $entry->trade_good_id),
                'itemId' => $item->id,
                'name' => $item->name,
                'image' => $item->image,
                'infoUrl' => url('/item/info/s/'.$item->id),
                'color' => $item->rarity?->color() ?? '#666666',
                'detail' => $buying ? 'Требуемый навык: '.$entry->required_skill_lvl : 'Торговый груз',
                'badge' => match (true) {
                    ! $page['licensed'] => 'нужна лицензия',
                    ! $hasSkill => 'недостаточно навыка',
                    ! $canTrade => 'покупка недоступна',
                    $buying => 'доступен для покупки',
                    default => 'принимается сейчас',
                },
                'available' => $available,
                'price' => $price,
                'experience' => $buying ? null : (int) $entry->exp_per_unit,
                'max' => max(1, min(10000, $limit)),
                'canTrade' => $canTrade,
            ];
        }

        return [
            'tab' => $tab,
            'tabs' => [
                'purchase' => route('trade.show', ['post' => $post->id, 'tab' => 'purchase']),
                'sale' => route('trade.show', ['post' => $post->id, 'tab' => 'sale']),
            ],
            'exitUrl' => route('npc', $post->npc_id),
            'actionUrl' => route('trade.act', [$post->id, $tab]),
            'licenseUrl' => route('trade.act', [$post->id, 'license']),
            'licensePrice' => (int) $post->license_price,
            'licensed' => $page['licensed'],
            'money' => $page['money'],
            'level' => $page['level'],
            'skillProgress' => $page['skillProgress'],
            'skillProgressTitle' => $page['skillProgressTitle'],
            'cargoCount' => $page['cargoCount'],
            'capacity' => $page['capacity'],
            'items' => $items,
        ];
    }
}
