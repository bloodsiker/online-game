<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Auction\Application\DTOs\ExchangeFilterDTO;
use App\Modules\Structure\Auction\Application\Services\AuctionItemSelectionFilter;
use App\Modules\Structure\Auction\Application\UseCases\BuyLot;
use App\Modules\Structure\Auction\Application\UseCases\CancelLot;
use App\Modules\Structure\Auction\Application\UseCases\CancelOrder;
use App\Modules\Structure\Auction\Application\UseCases\CreateLot;
use App\Modules\Structure\Auction\Application\UseCases\CreateOrder;
use App\Modules\Structure\Auction\Application\UseCases\FulfillOrder;
use App\Modules\Structure\Auction\Application\UseCases\GetAuctionLots;
use App\Modules\Structure\Auction\Application\UseCases\GetClaims;
use App\Modules\Structure\Auction\Application\UseCases\GetExchangeOrders;
use App\Modules\Structure\Auction\Application\UseCases\GetLotForEdit;
use App\Modules\Structure\Auction\Application\UseCases\GetMyOrders;
use App\Modules\Structure\Auction\Application\UseCases\GetSaleProceeds;
use App\Modules\Structure\Auction\Application\UseCases\GetSellableItems;
use App\Modules\Structure\Auction\Application\UseCases\TakeClaim;
use App\Modules\Structure\Auction\Application\UseCases\TakeSaleProceeds;
use App\Modules\Structure\Auction\Application\UseCases\UpdateLot;
use App\Modules\Structure\Auction\Presentation\Services\AuctionPagePresenter;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuctionController extends Controller
{
    public function __construct(
        private readonly CreateLot $createLot,
        private readonly CancelLot $cancelLot,
        private readonly BuyLot $buyLot,
        private readonly CreateOrder $createOrder,
        private readonly CancelOrder $cancelOrder,
        private readonly FulfillOrder $fulfillOrder,
        private readonly TakeClaim $takeClaim,
        private readonly GetAuctionLots $getAuctionLots,
        private readonly GetLotForEdit $getLotForEdit,
        private readonly GetExchangeOrders $getExchangeOrders,
        private readonly GetMyOrders $getMyOrders,
        private readonly GetClaims $getClaims,
        private readonly GetSaleProceeds $getSaleProceeds,
        private readonly TakeSaleProceeds $takeSaleProceeds,
        private readonly GetSellableItems $getSellableItems,
        private readonly ItemTooltipCollector $tooltipCollector,
        private readonly AuctionItemSelectionFilter $itemSelectionFilter,
        private readonly AuctionPagePresenter $pages,
        private readonly UpdateLot $updateLot,
    ) {}

    public function index(int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::find($id);

        if (! $auction) {
            return $this->redirectWithMessage('Построение не найдено.');
        }

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $auctionSlots = $this->getAuctionLots->execute($auction->id);
        $this->tooltipCollector->collectFrom(new ItemModelTooltipStrategy($auctionSlots->pluck('item')->filter()));
        $itemTooltipScript = $this->tooltipCollector->renderScript();

        return $this->render('auction::list', compact('auction', 'user', 'auctionSlots', 'commissionShop', 'exchange', 'itemTooltipScript'));
    }

    public function myLot(int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::find($id);

        if (! $auction) {
            return $this->redirectWithMessage('Построение не найдено.');
        }

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $auctionSlots = $this->getAuctionLots->execute($auction->id, $user->id);
        $this->tooltipCollector->collectFrom(new ItemModelTooltipStrategy($auctionSlots->pluck('item')->filter()));
        $itemTooltipScript = $this->tooltipCollector->renderScript();

        return $this->render('auction::list_my_lot', compact('auction', 'user', 'auctionSlots', 'commissionShop', 'exchange', 'itemTooltipScript'));
    }

    public function myLotEdit(int $id, int $slotId): mixed
    {
        if (request()->isMethod('POST')) {
            $data = request()->validate(['form.price' => ['required', 'integer', 'min:1'], 'form.amount' => ['required', 'integer', 'min:1'], 'form.is_anonymous' => ['nullable', 'boolean']]);
            $result = $this->updateLot->execute(Auth::user(), Structure::findOrFail($id), $slotId, (int) $data['form']['amount'], (int) $data['form']['price'], (bool) ($data['form']['is_anonymous'] ?? false));
            if (request()->expectsJson()) {
                return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? route('auction.my_lot', ['id' => $id]) : null]);
            }

            return redirect()->route('auction.my_lot', ['id' => $id])->with('message', $result->message);
        }

        $user = Auth::user();
        $auction = Structure::find($id);

        if (! $auction) {
            return $this->redirectWithMessage('Построение не найдено.');
        }

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $itemEdit = $this->getLotForEdit->execute($slotId, $user->id);
        abort_unless($itemEdit && (int) $itemEdit->structure_id === $id, 404);

        return $this->render('auction::edit_lot', compact('auction', 'user', 'itemEdit', 'commissionShop', 'exchange'));
    }

    public function myLotCancel(int $id, int $slotId): mixed
    {
        $user = Auth::user();
        $auction = Structure::find($id);

        if (! $auction) {
            return $this->redirectWithMessage('Построение не найдено.');
        }

        $result = $this->cancelLot->execute($user, $auction, $slotId);
        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.my_lot', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.my_lot', ['id' => $auction->id]);
    }

    public function newLot(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::find($id);

        if (! $auction) {
            return $this->redirectWithMessage('Построение не найдено.');
        }

        $selectedItem = null;
        if ($request->filled('iid')) {
            $selectedItem = Backpack::where('item_id', (int) $request->input('iid'))
                ->where('user_id', $user->id)
                ->with('item')
                ->first();
        }

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $filter = $this->selectionFilter($request);
        $itemsToSell = $this->getSellableItems->execute(userId: $user->id, filter: $filter);
        $this->tooltipCollector->collectFrom(new ItemModelTooltipStrategy($itemsToSell->pluck('item')->filter()));
        $itemTooltipScript = $this->tooltipCollector->renderScript();

        return $this->render('auction::new_lot', compact('auction', 'user', 'itemsToSell', 'selectedItem', 'commissionShop', 'exchange', 'filter', 'itemTooltipScript'));
    }

    public function newLotSave(Request $request, int $id): mixed
    {
        $data = $request->validate([
            'form.item_id' => 'required|integer',
            'form.amount' => 'required|integer|min:1',
            'form.price' => 'required|integer|min:1',
            'form.is_anonymous' => 'nullable|boolean',
        ]);

        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->createLot->execute(
            user: $user,
            auction: $auction,
            itemId: (int) $data['form']['item_id'],
            amount: (int) $data['form']['amount'],
            price: (int) $data['form']['price'],
            isAnonymous: (bool) ($data['form']['is_anonymous'] ?? false),
        );

        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.new_lot', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.new_lot', ['id' => $auction->id]);
    }

    public function buyItem(Request $request, int $id, int $itemId): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->buyLot->execute($user, $auction, $itemId);
        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->back()->getTargetUrl() : null]);
        }

        return redirect()->back();
    }

    public function exchange(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $filter = new ExchangeFilterDTO(
            matching: $request->input('filter.matching', '1') === '1',
            name: $request->filled('filter.name') ? $request->input('filter.name') : null,
            type: $request->filled('filter.type') ? $request->input('filter.type') : null,
            countMin: $request->filled('filter.count_min') ? (int) $request->input('filter.count_min') : null,
            countMax: $request->filled('filter.count_max') ? (int) $request->input('filter.count_max') : null,
        );

        [$commissionShop, $exchangeStructure] = $this->resolveSiblingStructures($auction);
        $orders = $this->getExchangeOrders->execute($auction->id, $user->id, $filter);
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($orders->pluck('shareItem')->filter()->unique('id')));
        $itemTooltipScript = $this->tooltipCollector->renderScript();
        $filterRaw = $request->input('filter', []);

        return $this->render('auction::exchange', [
            'auction' => $auction,
            'user' => $user,
            'orders' => $orders,
            'filter' => $filterRaw,
            'commissionShop' => $commissionShop,
            'exchange' => $exchangeStructure,
            'itemTooltipScript' => $itemTooltipScript,
        ]);
    }

    public function myOrders(int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $orders = $this->getMyOrders->execute($auction->id, $user->id);
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($orders->pluck('shareItem')->filter()->unique('id')));
        $itemTooltipScript = $this->tooltipCollector->renderScript();

        return $this->render('auction::my_orders', compact('auction', 'user', 'orders', 'commissionShop', 'exchange', 'itemTooltipScript'));
    }

    public function newOrder(Request $request, int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $selectedItem = null;
        if ($request->filled('siid')) {
            $selectedItem = ShareItem::where('id', (int) $request->input('siid'))
                ->where('is_auction_sellable', 1)
                ->first();
        }

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $filter = $this->selectionFilter($request);
        $shareItems = $this->itemSelectionFilter->apply(ShareItem::where('is_auction_sellable', 1), $filter)
            ->orderBy('name->ru')->orderBy('id')->paginate(20)->withQueryString();
        $tooltipItems = $shareItems->getCollection();
        if ($selectedItem !== null) {
            $tooltipItems = $tooltipItems->concat([$selectedItem])->unique('id');
        }
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($tooltipItems));
        $itemTooltipScript = $this->tooltipCollector->renderScript();

        return $this->render('auction::new_order', compact('auction', 'user', 'shareItems', 'selectedItem', 'commissionShop', 'exchange', 'itemTooltipScript', 'filter'));
    }

    private function render(string $view, array $data): mixed
    {
        return $this->pages->respond($view, $data, $this->tooltipCollector);
    }

    private function selectionFilter(Request $request): array
    {
        $data = $request->validate([
            'filter' => ['sometimes', 'array'],
            'filter.name' => ['nullable', 'string', 'max:100'],
            'filter.type' => ['nullable', Rule::enum(ShareItemType::class)],
        ]);

        return [
            'name' => trim($data['filter']['name'] ?? ''),
            'type' => $data['filter']['type'] ?? '',
        ];
    }

    public function newOrderSave(Request $request, int $id): mixed
    {
        $data = $request->validate([
            'form.share_item_id' => 'required|integer',
            'form.count' => 'required|integer|min:1',
            'form.price' => 'required|integer|min:1',
            'form.is_anonymous' => 'nullable|boolean',
        ]);

        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->createOrder->execute(
            user: $user,
            auction: $auction,
            shareItemId: (int) $data['form']['share_item_id'],
            count: (int) $data['form']['count'],
            price: (int) $data['form']['price'],
            isAnonymous: (bool) ($data['form']['is_anonymous'] ?? false),
        );

        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.my_orders', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.my_orders', ['id' => $auction->id]);
    }

    public function cancelOrder(int $id, int $orderId): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->cancelOrder->execute($user, $auction, $orderId);
        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.my_orders', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.my_orders', ['id' => $auction->id]);
    }

    public function fulfillOrder(Request $request, int $id, int $orderId): mixed
    {
        $data = $request->validate(['count' => 'nullable|integer|min:1']);

        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->fulfillOrder->execute($user, $auction, $orderId, (int) ($data['count'] ?? 1));
        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.exchange', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.exchange', ['id' => $auction->id]);
    }

    public function claims(int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $claims = $this->getClaims->execute($auction->id, $user->id);
        $saleProceeds = collect();
        $group = 'exchange';
        $mode = 'claims';

        return $this->render('auction::claims', compact('auction', 'user', 'claims', 'saleProceeds', 'commissionShop', 'exchange', 'group', 'mode'));
    }

    public function saleProceeds(int $id): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);
        [$commissionShop, $exchange] = $this->resolveSiblingStructures($auction);
        $claims = collect();
        $saleProceeds = $this->getSaleProceeds->execute([$commissionShop->id], $user->id);
        $group = 'commission';
        $mode = 'sale_proceeds';

        return $this->render('auction::claims', compact('auction', 'user', 'claims', 'saleProceeds', 'commissionShop', 'exchange', 'group', 'mode'));
    }

    public function claimTake(int $id, int $claimId): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);

        $result = $this->takeClaim->execute($user, $auction, $claimId);
        if (! $result->ok) {
            session()->flash('message', $result->message);
        }

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.claims', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.claims', ['id' => $auction->id]);
    }

    public function takeSaleProceeds(int $id, int $proceedsId): mixed
    {
        $user = Auth::user();
        $auction = Structure::findOrFail($id);
        $result = $this->takeSaleProceeds->execute($user, $auction, $proceedsId);
        session()->flash('message', $result->message);

        if (request()->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? redirect()->route('auction.sale_proceeds', ['id' => $auction->id])->getTargetUrl() : null]);
        }

        return redirect()->route('auction.sale_proceeds', ['id' => $auction->id]);
    }

    private function redirectWithMessage(string $message): mixed
    {
        if (request()->expectsJson()) {
            return response()->json(['message' => __($message)], 404);
        }

        return redirect()->back()->with('message', $message);
    }

    /**
     * Коммисионный магазин (лоты) и Биржа (заявки) — две отдельные структуры
     * на одной локации. По любой из них находим обе, чтобы вкладки-навигация
     * могли вести на правильный id независимо от того, на какой странице
     * сейчас находится игрок. Если соседняя структура не найдена — используем
     * саму структуру-якорь, чтобы не ронять страницу.
     *
     * @return array{0: Structure, 1: Structure}
     */
    private function resolveSiblingStructures(Structure $anchor): array
    {
        $commissionShop = $anchor->isAuction()
            ? $anchor
            : Structure::where('location_id', $anchor->location_id)->where('type', Structure::TYPE_AUCTION)->first() ?? $anchor;

        $exchange = $anchor->isAuctionExchange()
            ? $anchor
            : Structure::where('location_id', $anchor->location_id)->where('type', Structure::TYPE_AUCTION_EXCHANGE)->first() ?? $anchor;

        return [$commissionShop, $exchange];
    }
}
