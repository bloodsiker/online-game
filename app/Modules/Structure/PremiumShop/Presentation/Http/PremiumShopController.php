<?php

declare(strict_types=1);

namespace App\Modules\Structure\PremiumShop\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\PremiumShopItemTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Payments\Application\Services\PaymentOrderService;
use App\Modules\Payments\Domain\Enums\PaymentOrderStatus;
use App\Modules\Payments\Infrastructure\Luko\LukoClient;
use App\Modules\Payments\Infrastructure\Nbu\NbuExchangeRate;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use App\Modules\Share\Infrastructure\Persistence\SchemaTables;
use App\Modules\Structure\Bank\Infrastructure\Persistence\Models\BankStock;
use App\Modules\Structure\Bank\Presentation\Services\BankPagePresenter;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\PremiumShop\Application\UseCases\GetShopItems;
use App\Modules\Structure\PremiumShop\Application\UseCases\PurchaseCart;
use App\Modules\Structure\Shop\Application\Services\ShopCartService;
use App\Modules\Structure\Shop\Presentation\Http\ShopResponse;
use App\Modules\Structure\Shop\Presentation\ViewData\ShopPagePayload;
use App\Modules\User\Domain\Contracts\PublicCharacterReader;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PremiumShopController extends Controller
{
    private const SHOP_ID = 10;

    public function __construct(
        private readonly ShopCartService $shopCartService,
        private readonly ItemTooltipCollector $collector,
        private readonly PurchaseCart $purchaseCart,
        private readonly GetShopItems $getShopItems,
        private readonly ShopPagePayload $payload,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = Structure::with('categories')->findOrFail(self::SHOP_ID);

        $activeCategoryId = $request->integer('category_id', $shop->categories->first()?->id ?? 0);

        $items = $this->getShopItems->execute($shop->id, $activeCategoryId);
        $cart = $this->shopCartService->getCart($user, $shop->id);

        $this->collector->collectFrom(new PremiumShopItemTooltipStrategy($items));
        // Товары в корзине могут принадлежать другой категории, чем сейчас открыта —
        // без этого тултип на названии в корзине не найдёт данные и не покажется.
        $this->collector->collectFrom(new PremiumShopItemTooltipStrategy(
            $cart->getItems()->map(fn ($cartItem) => $cartItem->shopItem)
        ));

        return ShopResponse::page(
            $request,
            'premium_shop::buy',
            $this->payload->premium($user, $shop, $activeCategoryId, $items, $cart, $this->collector),
        );
    }

    public function buy(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->purchaseCart->execute($user, self::SHOP_ID);

        if ($request->expectsJson()) {
            return ShopResponse::action($result->ok, $result->message);
        }

        if (! $result->ok) {
            session()->flash('message', $result->message);
        }

        return redirect()->back();
    }

    public function addCart(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->shopCartService->addItem(
            $user,
            $request->integer('shop_item_id'),
            $request->integer('quantity'),
            self::SHOP_ID,
        );

        return $request->expectsJson() ? ShopResponse::action() : redirect()->back();
    }

    public function deleteCart(int $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->shopCartService->removeItem($user, $id, self::SHOP_ID);

        return request()->expectsJson() ? ShopResponse::action() : redirect()->back();
    }

    public function updateCart(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_item_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        $user = $request->user();
        $item = $this->shopCartService->updateQuantity(
            user: $user,
            shopItemId: (int) $data['shop_item_id'],
            quantity: (int) $data['quantity'],
            structureId: self::SHOP_ID,
        );
        $cart = $this->shopCartService->getCart($user, self::SHOP_ID);

        return response()->json([
            'quantity' => (int) $item->quantity,
            'line_price' => format_money($item->quantity * $item->shopItem->price),
            'line_diamond' => format_money($item->quantity * $item->shopItem->diamond),
            'total_price' => format_money($cart->getTotalPrice()),
            'total_diamond' => format_money($cart->getTotalDiamond()),
        ]);
    }

    public function clearCart(): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->shopCartService->clearCart($user, self::SHOP_ID);

        return request()->expectsJson() ? ShopResponse::action() : redirect()->back();
    }

    public function topup(Request $request, PublicCharacterReader $characters): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $paymentSettings = app(SchemaTables::class)->has('payment_settings')
            ? DB::table('payment_settings')->find(1) : null;
        $paymentOrders = $paymentSettings
            ? PaymentOrder::query()->where('user_id', $user->id)
                ->orderByDesc('id')->paginate(20, ['*'], 'orders_page') : null;
        $paymentRequestId = (string) Str::uuid();
        $paymentRate = ($paymentSettings?->diamond_price_minor ?? 650) / 100;
        $paymentDefaultDiamonds = max(1, (int) ceil(($paymentSettings?->minimum_amount_minor ?? 50000) / ($paymentSettings?->diamond_price_minor ?: 650)));
        $orders = $paymentOrders ? [
            'rows' => $paymentOrders->getCollection()->map(fn (PaymentOrder $order) => [
                'id' => $order->id,
                'url' => route('payments.orders.show', $order->public_id),
                'created' => $order->created_at->format('d.m.Y H:i'),
                'amount' => $order->formattedAmount(),
                'diamonds' => format_money($order->diamonds),
                'status' => $order->status->label(),
                'button' => $order->status === PaymentOrderStatus::PENDING ? __('payments.open_pay') : __('payments.open'),
            ])->values()->all(),
            'pagination' => $paymentOrders->withQueryString()->links()->toHtml(),
        ] : null;

        if ($request->expectsJson()) {
            return response()->json(['orders' => $orders])->header('Cache-Control', 'private, no-store');
        }

        $paymentAdministrator = $characters->find(userId: 1);
        $payload = [
            'labels' => __('payments'),
            'action' => route('payments.orders.store'),
            'requestId' => $paymentRequestId,
            'enabled' => (bool) $paymentSettings?->is_enabled,
            'rateMinor' => $paymentSettings?->diamond_price_minor ?: 650,
            'minimum' => $paymentDefaultDiamonds,
            'diamonds' => old('diamonds', $paymentDefaultDiamonds),
            'error' => session('errors')?->first(),
            'errorCurrency' => old('currency'),
            'orders' => $orders,
            'currencies' => $this->topupCurrencies(),
        ];

        return view('premium_shop::topup', compact('user', 'paymentSettings', 'paymentRate', 'paymentAdministrator', 'payload'));
    }

    /**
     * Вкладки страницы пополнения: курс к USD, символ и свой request_id (ордер одной вкладки
     * не должен переиспользоваться другой).
     *
     * @return array<string, array{enabled: bool, fx: float, symbol: string, requestId: string}>
     */
    private function topupCurrencies(): array
    {
        $orders = app(PaymentOrderService::class);
        $luko = app(LukoClient::class);

        return [
            'usdt' => ['enabled' => $orders->providersFor('usdt') !== [], 'fx' => 1.0, 'symbol' => '$', 'requestId' => (string) Str::uuid()],
            'uah' => ['enabled' => $orders->providersFor('uah') !== [], 'fx' => app(NbuExchangeRate::class)->usdToUah(), 'symbol' => '₴', 'requestId' => (string) Str::uuid()],
            'rub' => ['enabled' => $orders->providersFor('rub') !== [], 'fx' => $luko->usdToRub(), 'symbol' => '₽', 'requestId' => (string) Str::uuid()],
        ];
    }

    public function stock(Request $request, ItemTooltipCollector $tooltipCollector): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        $stock = BankStock::current();

        $userTotal = 0.0;
        $reachedTierIndex = -1;

        if ($stock) {
            $stock->load('tiers.items.shareItem');

            $userTotal = (float) $stock->contributions()
                ->where('user_id', $user->id)
                ->sum('amount');

            foreach ($stock->tiers as $i => $tier) {
                if ($userTotal >= $tier->diamond_threshold) {
                    $reachedTierIndex = $i;
                }
            }

            $shareItems = $stock->tiers
                ->flatMap(fn ($tier) => $tier->items->map->shareItem)
                ->filter()
                ->unique('id');

            $tooltipCollector->collectFrom(new ShareItemTooltipStrategy($shareItems));
        }

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('premium_shop::stock', [
                'user' => $user,
                'stock' => $stock,
                'userTotal' => $userTotal,
                'reachedTierIndex' => $reachedTierIndex,
                'itemTooltipScript' => $stock ? $tooltipCollector->renderScript() : '',
            ]);
        }

        $bankContext = $request->query('from') === 'bank';
        $payload = [
            'kind' => 'stock',
            'title' => __('Акции'),
            'tooltips' => $tooltipCollector->all(),
            'stock' => $stock ? [
                'name' => $stock->name,
                'startsAt' => $stock->starts_at->locale(app()->getLocale())->translatedFormat('j F Y H:i'),
                'endsAt' => $stock->ends_at->locale(app()->getLocale())->translatedFormat('j F Y H:i'),
                'total' => $userTotal,
                'tiers' => $stock->tiers->map(fn ($tier, $index): array => [
                    'id' => $tier->id,
                    'threshold' => (float) $tier->diamond_threshold,
                    'reached' => $index <= $reachedTierIndex,
                    'items' => $tier->items->filter(fn ($item) => $item->shareItem !== null)
                        ->map(fn ($item): array => [
                            'id' => $item->id,
                            'itemId' => $item->share_item_id,
                            'image' => $item->shareItem->image,
                            'name' => $item->shareItem->name,
                            'count' => $item->count,
                            'url' => route('items.info.share', ['id' => $item->share_item_id]),
                        ])->values()->all(),
                ])->values()->all(),
            ] : null,
        ];

        if ($bankContext) {
            $payload += app(BankPagePresenter::class)->stock();
        }

        if ($request->expectsJson()) {
            return response()->json($payload, 200, ['Cache-Control' => 'no-store']);
        }

        if ($bankContext) {
            return view('bank::vue-page', compact('payload'));
        }

        return view('game-pages.vue', [
            'title' => $payload['title'],
            'entry' => 'resources/js/stock/app.js',
            'payload' => $payload,
            'itemTooltips' => true,
            'navigation' => 'premium_shop::_nav',
            'navigationData' => ['activeMenu' => 'stock'],
        ]);
    }
}
