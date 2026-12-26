<?php

declare(strict_types=1);

namespace App\Modules\Influence\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Commerce\Application\Services\PurchaseLogger;
use App\Modules\Commerce\Application\Services\ShopPurchaseLimitService;
use App\Modules\Commerce\Domain\Enums\PurchaseSourceType;
use App\Modules\Commerce\Domain\Exceptions\PurchaseLimitExceeded;
use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Influence\Infrastructure\Persistence\Models\InfluenceShopItem;
use App\Modules\Influence\Infrastructure\Persistence\Models\InfluenceShopSection;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class InfluenceShopController extends Controller
{
    public function __construct(
        private readonly MapInfluenceRequirementService $requirements,
        private readonly BackpackService $backpackService,
        private readonly PurchaseLogger $purchaseLogger,
        private readonly ShopPurchaseLimitService $purchaseLimits = new ShopPurchaseLimitService,
    ) {}

    public function index(int $structure, Request $request, ItemTooltipCollector $tooltips): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $shop = Structure::query()->whereKey($structure)->where('type', Structure::TYPE_SHOP)->firstOrFail();
        $sections = InfluenceShopSection::query()
            ->where('structure_id', $shop->id)
            ->where('is_active', true)
            ->with(['map', 'items' => fn ($query) => $query->where('is_active', true)->with('item')])
            ->orderBy('sort_order')
            ->get()
            ->map(function (InfluenceShopSection $section) use ($user): InfluenceShopSection {
                $points = $this->requirements->has($user->id, $section->map_id, 0)
                    ? (int) DB::table('map_influences')->where('user_id', $user->id)->where('map_id', $section->map_id)->value('influence')
                    : 0;
                $section->setAttribute('player_influence', $points);

                return $section;
            });

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('influence::shop', compact('shop', 'sections', 'user'));
        }

        $tooltips->collectFrom(new ShareItemTooltipStrategy($sections->flatMap->items->pluck('item')->filter()->unique('id')->values()));
        $payload = [
            'kind' => 'influence-shop',
            'name' => $shop->name,
            'money' => $user->money,
            'diamond' => $user->diamond,
            'message' => session('message'),
            'back' => route('location'),
            'tooltips' => $tooltips->all(),
            'sections' => $sections->map(fn (InfluenceShopSection $section) => [
                'id' => $section->id,
                'name' => $section->name,
                'points' => $section->player_influence,
                'items' => $section->items->filter(fn ($entry) => $entry->item !== null)
                    ->map(function (InfluenceShopItem $entry) use ($shop, $section, $user): array {
                        $required = max($entry->required_influence, $section->required_influence);
                        $limit = $this->purchaseLimits->availability($user, $entry);

                        return [
                            'id' => $entry->id,
                            'itemId' => $entry->item->id,
                            'name' => $entry->item->name,
                            'image' => $entry->item->image,
                            'info' => route('items.info.share', ['id' => $entry->item->id]),
                            'buy' => route('influence.shop.buy', [$shop->id, $entry->id]),
                            'required' => $required,
                            'unlocked' => $section->player_influence >= $required,
                            'price' => $entry->price,
                            'diamond' => (float) $entry->diamond,
                            'limit' => $limit['label'] ?? null,
                            'available' => ($limit['remaining'] ?? null) === 0 && $limit['available_at']
                                ? __('commerce.purchase_available', ['date' => $limit['available_at']->format('d.m.Y H:i')])
                                : null,
                        ];
                    })->values()->all(),
            ])->values()->all(),
        ];

        return $request->expectsJson() ? response()->json($payload, 200, ['Cache-Control' => 'no-store']) : view('game-pages.vue', [
            'title' => $shop->name,
            'entry' => 'resources/js/influence-shop/app.js',
            'payload' => $payload,
            'itemTooltips' => true,
        ]);
    }

    public function buy(Request $request, int $structure, InfluenceShopItem $shopItem): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $quantity = max(1, min(999, $request->integer('quantity', 1)));

        try {
            $message = DB::transaction(function () use ($user, $structure, $shopItem, $quantity): string {
                $item = InfluenceShopItem::query()->with(['section', 'item'])->lockForUpdate()->findOrFail($shopItem->id);
                abort_unless((int) $item->section->structure_id === $structure && $item->is_active && $item->section->is_active, 404);
                $required = max((int) $item->required_influence, (int) $item->section->required_influence);
                if (! $this->requirements->has($user->id, (int) $item->section->map_id, $required)) {
                    return 'Недостаточно влияния для покупки этого товара.';
                }

                /** @var User $lockedUser */
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
                $purchase = DB::table('influence_shop_purchases')
                    ->where('user_id', $user->id)
                    ->where('influence_shop_item_id', $item->id)
                    ->lockForUpdate()
                    ->first();
                if ($item->purchase_limit !== null && ((int) ($purchase->quantity ?? 0) + $quantity) > $item->purchase_limit) {
                    return 'Превышен лимит покупки этого товара.';
                }

                $money = $item->price * $quantity;
                $diamond = $item->diamond * $quantity;
                if ($lockedUser->money < $money || $lockedUser->diamond < $diamond) {
                    return 'Недостаточно средств.';
                }

                $this->purchaseLimits->reserve($lockedUser, $item, $quantity);
                $lockedUser->decrement('money', $money);
                $lockedUser->decrement('diamond', $diamond);
                $this->backpackService->addItemByShareItem($lockedUser, $item->item, $quantity);
                DB::table('influence_shop_purchases')->updateOrInsert(
                    ['user_id' => $user->id, 'influence_shop_item_id' => $item->id],
                    ['quantity' => (int) ($purchase->quantity ?? 0) + $quantity, 'created_at' => $purchase->created_at ?? now(), 'updated_at' => now()],
                );

                $shop = Structure::query()->findOrFail($structure);
                $this->purchaseLogger->record(
                    user: $lockedUser,
                    sourceType: PurchaseSourceType::InfluenceShop,
                    lines: [[
                        'item' => $item->item,
                        'quantity' => $quantity,
                        'unit_price' => (int) $item->price,
                        'unit_diamond' => (int) $item->diamond,
                        'metadata' => [
                            'required_influence' => $required,
                            'section_name' => $item->section->getTranslation('name', 'ru', false),
                        ],
                    ]],
                    structure: $shop,
                    sourceId: (int) $item->section->map_id,
                    metadata: ['map_id' => (int) $item->section->map_id],
                );

                return 'Товар куплен.';
            });

        } catch (PurchaseLimitExceeded $exception) {
            $message = $exception->getMessage();
        }

        $success = $message === 'Товар куплен.';
        if ($request->expectsJson()) {
            return response()->json(['success' => $success, 'message' => $success ? '' : __($message)]);
        }

        return $success ? back() : back()->with('message', $message);
    }
}
