<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Presentation\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Share\Domain\Enums\ShareItemType;
use Illuminate\Support\Facades\Storage;

final readonly class AuctionPagePresenter
{
    public function __construct(private PremiumBonusService $premium,
        private readonly BackpackService $backpack,
    ) {}

    public function respond(string $view, array $data, ItemTooltipCollector $tooltips): mixed
    {
        if (request()->boolean('plain') && ! request()->expectsJson()) {
            return view($view, $data);
        }
        $auction = $data['auction'];
        $user = $data['user'];
        $kind = ['list' => 'buy', 'list_my_lot' => 'my_lot', 'edit_lot' => 'edit_lot'][str_replace('auction::', '', $view)] ?? str_replace('auction::', '', $view);
        if ($kind === 'claims' && ($data['mode'] ?? '') === 'sale_proceeds') {
            $kind = 'sale_proceeds';
        }
        $commission = in_array($kind, ['buy', 'my_lot', 'edit_lot', 'new_lot', 'sale_proceeds'], true);
        $tabs = [];
        $definitions = $commission
            ? ['buy' => ['Купить товар', 'auction'], 'my_lot' => ['Мои лоты', 'auction.my_lot'], 'new_lot' => ['Новый лот', 'auction.new_lot'], 'sale_proceeds' => ['Выручка', 'auction.sale_proceeds']]
            : ['exchange' => ['Продать', 'auction.exchange'], 'my_orders' => ['Мои заявки', 'auction.my_orders'], 'new_order' => ['Новая заявка', 'auction.new_order'], 'claims' => ['Получить', 'auction.claims']];
        foreach ($definitions as $key => [$label, $route]) {
            $tabs[] = ['key' => $key, 'label' => __($label), 'url' => route($route, ['id' => $auction->id])];
        }
        $owned = static function ($slot): array {
            $item = $slot->item;
            $info = $item?->itemInfo;

            return ['id' => (int) $slot->id, 'itemId' => (int) $slot->item_id, 'name' => $info?->name ?? __('Предмет удалён'), 'image' => $info?->image, 'type' => $info?->type?->value, 'typeName' => $info?->getTypeName(), 'rarity' => $info?->rarity?->value, 'color' => $info?->rarity?->color(), 'basePrice' => (int) $info?->price, 'count' => (int) $slot->count, 'infoUrl' => $item ? route('items.info', ['id' => $item->id]) : null];
        };
        $shared = static fn ($info): array => ['id' => (int) $info->id, 'itemId' => (int) $info->id, 'name' => $info->name, 'image' => $info->image, 'type' => $info->type->value, 'typeName' => $info->getTypeName(), 'rarity' => $info->rarity?->value, 'color' => $info->rarity?->color(), 'basePrice' => (int) $info->price, 'infoUrl' => route('items.info.share', ['id' => $info->id])];
        $rows = [];
        foreach ($data['auctionSlots'] ?? [] as $slot) {
            $rows[] = $owned($slot) + ['price' => (int) $slot->price, 'anonymous' => (bool) $slot->is_anonymous,
                'user' => $slot->is_anonymous ? null : $this->user($slot->user),
                'buyUrl' => route('auction.buy_item', ['id' => $auction->id, 'itemId' => $slot->item_id]),
                'editUrl' => route('auction.my_lot.edit', ['id' => $auction->id, 'slotId' => $slot->id]),
                'cancelUrl' => route('auction.my_lot.cancel', ['id' => $auction->id, 'slotId' => $slot->id])];
        }
        foreach ($data['orders'] ?? [] as $order) {
            $rows[] = array_merge($shared($order->shareItem), ['id' => $order->id, 'count' => (int) $order->count, 'price' => (int) $order->price,
                'anonymous' => (bool) $order->is_anonymous, 'user' => $kind === 'my_orders' || $order->is_anonymous ? null : $this->user($order->user),
                'cancelUrl' => route('auction.order.cancel', ['id' => $auction->id, 'orderId' => $order->id]),
                'fulfillUrl' => route('auction.order.fulfill', ['id' => $auction->id, 'orderId' => $order->id])]);
        }
        $claims = collect($data['claims'] ?? []);
        if ($claims->isNotEmpty()) {
            $tooltips->collectFrom(new ItemModelTooltipStrategy($claims->pluck('item')->filter()));
        }
        foreach ($claims as $claim) {
            $rows[] = $owned($claim) + ['date' => $claim->created_at->format('d.m.Y H:i'), 'takeUrl' => route('auction.claim.take', ['id' => $auction->id, 'claimId' => $claim->id])];
        }
        foreach ($data['saleProceeds'] ?? [] as $proceeds) {
            $rows[] = ['id' => $proceeds->id, 'name' => $proceeds->history?->item?->itemInfo?->name ?? __('Предмет удалён'), 'count' => (int) $proceeds->history?->count, 'amount' => (int) $proceeds->amount, 'date' => $proceeds->created_at->format('d.m.Y H:i'), 'takeUrl' => route('auction.sale_proceeds.take', ['id' => $auction->id, 'proceedsId' => $proceeds->id])];
        }
        $selected = $data['selectedItem'] ?? $data['itemEdit'] ?? null;
        if ($selected?->item) {
            $tooltips->collectFrom(new ItemModelTooltipStrategy(collect([$selected->item])));
        }
        $selectedData = $selected ? ($kind === 'new_order' ? $shared($selected) : $owned($selected)) : null;
        if ($selectedData && $kind === 'edit_lot') {
            $selectedData += ['price' => (int) $selected->price, 'anonymous' => (bool) $selected->is_anonymous];
        }
        $paginator = $data['shareItems'] ?? null;
        $page = [
            'kind' => $kind, 'rows' => $rows, 'tabs' => $tabs, 'url' => request()->url(), 'money' => (int) $user->money, 'diamonds' => (int) $user->diamond,
            'bag' => ['used' => $this->backpack->getCountableItemsCount($user), 'max' => $user->getBagCount()],
            'canAnonymous' => $this->premium->value((int) $user->id, $commission ? PremiumBonus::ANONYMOUS_AUCTION : PremiumBonus::ANONYMOUS_EXCHANGE) > 0,
            'exit' => ['label' => __('Выход'), 'url' => route('location')],
            'buildings' => [['label' => __('Комиссионный магазин'), 'url' => route('auction', ['id' => $data['commissionShop']->id])], ['label' => __('Биржа'), 'url' => route('auction.exchange', ['id' => $data['exchange']->id])]],
            'filter' => request()->input('filter', []), 'selected' => $selectedData,
            'items' => $kind === 'new_order' ? $paginator->getCollection()->map($shared)->all() : collect($data['itemsToSell'] ?? [])->map($owned)->all(),
            'types' => array_map(fn ($type) => ['value' => $type->value, 'label' => $type->label()], ShareItemType::cases()),
            'pagination' => $paginator?->hasPages() ? ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage(), 'previous' => $paginator->previousPageUrl(), 'next' => $paginator->nextPageUrl(), 'pages' => $paginator->getUrlRange(max(1, $paginator->currentPage() - 5), min($paginator->lastPage(), $paginator->currentPage() + 5)), 'firstUrl' => $paginator->url(1), 'lastUrl' => $paginator->url($paginator->lastPage())] : null,
            'tooltips' => $tooltips->all(),
        ];
        if ($kind === 'new_lot') {
            $page['saveUrl'] = route('auction.new_lot.save', ['id' => $auction->id]);
        }
        if ($kind === 'edit_lot') {
            $page['saveUrl'] = route('auction.my_lot.edit', ['id' => $auction->id, 'slotId' => $selected->id]);
        }
        if ($kind === 'new_order') {
            $page['saveUrl'] = route('auction.new_order.save', ['id' => $auction->id]);
        }

        return request()->expectsJson() ? response()->json($page) : view('auction::vue-page', compact('page'));
    }

    private function user($user): ?array
    {
        if (! $user) {
            return null;
        }
        $clan = $user->clanMembership?->clan;

        return ['name' => $user->name, 'level' => $user->player?->lvl, 'infoUrl' => route('info.user', ['id' => $user->id]), 'clanName' => $clan?->name, 'clanIcon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null, 'clanUrl' => $clan ? url('/clan-info/'.$clan->id) : null];
    }
}
