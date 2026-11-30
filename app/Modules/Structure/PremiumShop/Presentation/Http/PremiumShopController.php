<?php

declare(strict_types=1);

namespace App\Modules\Structure\PremiumShop\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\PremiumShopItemTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use App\Modules\Structure\Bank\Infrastructure\Persistence\Models\BankStock;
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
use Illuminate\Support\Facades\Schema;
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

    public function topup(PublicCharacterReader $characters): View
    {
        /** @var User $user */
        $user = Auth::user();

        $paymentSettings = Schema::hasTable('payment_settings')
            ? DB::table('payment_settings')->find(1) : null;
        $paymentOrders = $paymentSettings
            ? PaymentOrder::query()->where('user_id', $user->id)
                ->orderByDesc('id')->paginate(20, ['*'], 'orders_page') : null;
        $paymentRequestId = (string) Str::uuid();
        $paymentRate = ($paymentSettings?->diamond_price_minor ?? 650) / 100;
        $paymentDefaultDiamonds = max(1, (int) ceil(($paymentSettings?->minimum_amount_minor ?? 50000) / ($paymentSettings?->diamond_price_minor ?: 650)));
        $paymentAdministrator = $characters->find(userId: 1);

        return view('premium_shop::topup', compact('user', 'paymentSettings', 'paymentOrders', 'paymentRequestId', 'paymentRate', 'paymentDefaultDiamonds', 'paymentAdministrator'));
    }

    public function stock(ItemTooltipCollector $tooltipCollector): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        $stock = BankStock::current();

        $userTotal = 0.0;
        $reachedTierIndex = -1;
        $itemTooltipScript = '';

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
            $itemTooltipScript = $tooltipCollector->renderScript();
        }

        return view('premium_shop::stock', [
            'user' => $user,
            'stock' => $stock,
            'userTotal' => $userTotal,
            'reachedTierIndex' => $reachedTierIndex,
            'itemTooltipScript' => $itemTooltipScript,
        ]);
    }
}
