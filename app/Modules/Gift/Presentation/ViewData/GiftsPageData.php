<?php

declare(strict_types=1);

namespace App\Modules\Gift\Presentation\ViewData;

use App\Modules\Gift\Application\ItemTooltip\GiftTooltipStrategy;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class GiftsPageData
{
    public function make(User $user, LengthAwarePaginator $gifts, array $tooltips): array
    {
        return [
            'title' => __('gift.page_title', ['name' => $user->name]),
            'backLabel' => __('gift.back'),
            'backUrl' => route('info.user', $user->id),
            'emptyLabel' => __('gift.empty'),
            'tooltips' => $tooltips,
            'items' => array_map(fn ($gift): array => [
                'id' => $gift->id,
                'tooltipId' => GiftTooltipStrategy::PREFIX.$gift->id,
                'image' => $gift->shareItem?->image,
                'name' => $gift->shareItem?->name,
            ], $gifts->items()),
            'pagination' => [
                'visible' => $gifts->hasPages(),
                'previousUrl' => $gifts->previousPageUrl(),
                'nextUrl' => $gifts->nextPageUrl(),
                'previousLabel' => html_entity_decode(__('pagination.previous'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'nextLabel' => html_entity_decode(__('pagination.next'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            ],
        ];
    }
}
