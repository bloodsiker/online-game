<?php

declare(strict_types=1);

namespace App\Modules\Festival\Presentation\ViewData;

final class FestivalPageData
{
    public function make(array $source, int $npc, array $tooltips, string $kind = 'index'): array
    {
        $settings = $source['settings'] ?? null;
        $festival = $source['festival'] ?? null;
        $phase = $festival?->status;
        $collection = $phase === 'collection';
        $start = $collection ? $festival?->starts_at : $festival?->collection_ends_at;
        $end = $collection ? $festival?->collection_ends_at : $festival?->ends_at;
        $left = $end ? max(0, (int) now()->diffInSeconds($end, false)) : 0;
        $days = intdiv($left, 86400);
        $hours = intdiv($left % 86400, 3600);
        $minutes = intdiv($left % 3600, 60);

        return [
            'kind' => $kind,
            'url' => route('festival.'.$kind, $npc),
            'indexUrl' => route('festival.index', $npc),
            'rulesUrl' => route('festival.rules', $npc),
            'exitUrl' => route('location'),
            'labels' => __('festival'),
            'tooltips' => $tooltips,
            'configured' => $settings !== null && $settings->coin !== null,
            'hasFestival' => $festival !== null,
            'phase' => $phase,
            'participant' => isset($source['participant']) ? ['side' => $source['participant']->side, 'points' => $source['participant']->points] : null,
            'coin' => $settings?->coin ? ['name' => $settings->coin->name] : null,
            'coinCount' => $source['coinCount'] ?? 0,
            'claimable' => $source['claimable'] ?? 0,
            'isWinner' => $source['isWinner'] ?? false,
            'winnerSide' => $festival?->winner_side,
            'score' => $source['score'] ?? [],
            'endDate' => $end?->format('d.m.Y H:i'),
            'percent' => $end ? (int) max(0, min(100, round(100 - $left / max(1, $start->diffInSeconds($end, true)) * 100))) : 0,
            'leftText' => $days > 0 ? $days.' '.__('festival.unit_d').' '.$hours.' '.__('festival.unit_h')
                : ($hours > 0 ? $hours.' '.__('festival.unit_h').' '.$minutes.' '.__('festival.unit_m') : max(1, $minutes).' '.__('festival.unit_m')),
            'waitingText' => $settings?->launch_at?->isFuture() ? __('festival.starts_at', ['date' => $settings->launch_at->format('d.m.Y H:i')]) : __('festival.no_festival'),
            'shopUrl' => $source['shopUrl'] ?? null,
            'rates' => $source['rates']->map(fn ($rate): array => [
                'id' => $rate->share_item_id, 'name' => $rate->item->name, 'image' => $rate->item->image,
                'points' => $rate->points, 'have' => (int) ($source['owned'][(int) $rate->share_item_id] ?? 0),
                'infoUrl' => route('items.info.share', $rate->share_item_id),
            ])->values()->all(),
            'actions' => array_combine(['register', 'deposit', 'claim', 'exchange'], array_map(fn ($action) => route('festival.'.$action, $npc), ['register', 'deposit', 'claim', 'exchange'])),
        ];
    }
}
