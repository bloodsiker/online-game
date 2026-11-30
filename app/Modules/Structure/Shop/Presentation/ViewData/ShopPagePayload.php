<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Presentation\ViewData;

use App\Modules\Commerce\Application\Services\ShopPurchaseLimitService;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Reputation\Application\DTOs\ReputationShopCartDTO;
use App\Modules\Reputation\Application\DTOs\ReputationShopPageDTO;
use App\Modules\Reputation\Infrastructure\Persistence\Models\ReputationShopItem;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Shop\Application\DTOs\ShopBuyPageDTO;
use App\Modules\Structure\Shop\Application\DTOs\ShopCartDTO;
use App\Modules\Structure\Shop\Application\DTOs\ShopFilterDTO;
use App\Modules\Structure\Shop\Application\DTOs\ShopSellPageDTO;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

final readonly class ShopPagePayload
{
    public function __construct(private ShopPurchaseLimitService $limits) {}

    public function buy(ShopBuyPageDTO $page): array
    {
        $prefix = match ($page->shopType) {
            Structure::TYPE_BARTER_SHOP => 'barter_shop',
            Structure::TYPE_MAGE_TOWER => 'mage_tower',
            default => 'shop',
        };
        $base = route($prefix, ['id' => $page->shopId]);
        $params = ['id' => $page->shopId];
        $cart = $page->cart;

        return [
            'kind' => $prefix,
            'name' => $page->shopName,
            'description' => $this->description($page->shopDescription),
            'url' => $base,
            'navigation' => $this->shopTabs($page->shopId, $base, canSell: $prefix !== 'barter_shop'),
            'categories' => $this->categories($page->categories, $base, $page->activeCategoryId),
            'categoryId' => $page->activeCategoryId,
            'items' => array_values(array_map(fn ($item) => [
                ...get_object_vars($item),
                'availability' => $this->availability($item->purchaseAvailability),
            ], $page->items)),
            'cart' => $this->buyCart(
                $cart,
                fn (int $id): string => route($prefix.'.delete_cart', $params + ['cartId' => $id]),
                $page->ownedRequirementCounts,
            ),
            'routes' => [
                'add' => route($prefix.'.add_cart', $params),
                'update' => route($prefix.'.update_cart', $params),
                'clear' => route($prefix.'.clear_cart', $params),
                'checkout' => route($prefix.'.purchase', $params),
            ],
            'money' => $page->money,
            'diamonds' => $page->diamonds,
            'tooltips' => $page->tooltips,
            'filter' => [
                ...get_object_vars($page->filter),
                'active' => $page->filter->isActive(),
                'rarityOptions' => array_map(fn (ItemRarity $rarity): array => [
                    'id' => $rarity->value, 'name' => $rarity->label(), 'color' => $rarity->color(),
                ], ItemRarity::cases()),
                'sortOptions' => array_map(fn (string $id, string $label): array => [
                    'id' => $id, 'name' => __($label),
                ], array_keys(ShopFilterDTO::SORTS), ShopFilterDTO::SORTS),
                'classes' => $page->classOptions,
                'sets' => $page->setOptions,
                'total' => $page->totalItemsCount,
                'shown' => count($page->items),
                'level' => $page->playerLevel,
            ],
        ];
    }

    public function sell(ShopSellPageDTO $page, string $indexRoute): array
    {
        $params = ['id' => $page->shopId];
        $base = route($indexRoute, $params);
        $counts = array_column($page->items, 'count', 'itemId');

        return [
            'kind' => 'sell',
            'url' => route('shop.sell_item', $params),
            'navigation' => $this->shopTabs($page->shopId, $base, selling: true),
            'items' => collect($page->items)->sortBy([['typeName', 'asc'], ['name', 'asc']])->values()->all(),
            'cart' => [
                'lines' => array_map(fn ($line): array => [
                    ...get_object_vars($line),
                    'key' => $line->itemId,
                    'max' => min(1_000_000, max($line->quantity, $counts[$line->itemId] ?? 0)),
                    'linePrice' => format_money($line->total()),
                    'deleteUrl' => route('shop.sell_item.cart_delete', $params + ['cartId' => $line->cartId]),
                ], $page->sellCart->lines),
                'totalPrice' => format_money($page->sellCart->totalPrice()),
            ],
            'routes' => [
                'add' => route('shop.sell_item.cart_add', $params),
                'update' => route('shop.sell_item.cart_update', $params),
                'clear' => route('shop.sell_item.cart_clear', $params),
                'checkout' => route('shop.sell_item.cart_checkout', $params),
            ],
            'money' => $page->money,
            'diamonds' => $page->diamonds,
            'bag' => ['used' => $page->bagUsed, 'capacity' => $page->bagCapacity],
            'tooltips' => $page->tooltips,
        ];
    }

    public function premium(User $user, Structure $shop, int $categoryId, Collection $items, ShopCartDTO $cart, ItemTooltipCollector $tooltips): array
    {
        $base = route('premium.shop');

        return [
            'kind' => 'premium',
            'name' => (string) $shop->name,
            'description' => $this->description($shop->description),
            'url' => $base,
            'navigation' => [
                ['label' => __('Покупка'), 'url' => route('premium.topup'), 'external' => true],
                ['label' => __('Премиальный магазин'), 'url' => $base, 'active' => true],
                ['label' => __('Акции'), 'url' => route('premium.stock'), 'external' => true],
                ['label' => __('premium.title'), 'url' => route('premium.status'), 'external' => true],
                ['label' => __('Выход'), 'url' => route('location'), 'exit' => true],
            ],
            'categories' => $this->categories($shop->categories, $base, $categoryId),
            'categoryId' => $categoryId,
            'items' => $items->map(fn ($item): array => $this->offer($user, $item))->values()->all(),
            'cart' => $this->buyCart($cart, fn (int $id): string => route('premium.delete_cart', ['id' => $id])),
            'routes' => [
                'add' => route('premium.add_cart'),
                'update' => route('premium.update_cart'),
                'clear' => route('premium.clear_cart'),
                'checkout' => route('premium.buy'),
            ],
            'money' => (int) $user->money,
            'diamonds' => (int) $user->diamond,
            'tooltips' => $tooltips->all(),
        ];
    }

    public function reputation(User $user, ReputationShopPageDTO $page): array
    {
        $params = ['id' => $page->reputation->id];
        $base = route('reputation.shop', $params);

        return [
            'kind' => 'reputation',
            'name' => (string) $page->reputation->name,
            'url' => $base,
            'navigation' => [['label' => __('Назад'), 'url' => route('reputation.index', $params), 'exit' => true]],
            'categories' => $this->categories($page->categories, $base, $page->activeCategoryId),
            'categoryId' => $page->activeCategoryId,
            'items' => $page->items->map(fn ($item): array => $this->offer($user, $item, (int) $page->pr->points))
                ->values()->all(),
            'cart' => $this->reputationCart((int) $page->reputation->id, $page->cart),
            'routes' => [
                'add' => route('reputation.add_cart', $params),
                'update' => route('reputation.update_cart', $params),
                'clear' => route('reputation.clear_cart', $params),
                'checkout' => route('reputation.buy', $params),
            ],
            'money' => (int) $user->money,
            'diamonds' => (int) $user->diamond,
            'reputation' => (int) $page->pr->points,
            'tooltips' => $page->tooltips,
            'notice' => $page->message,
            'noticeError' => $page->messageType === 'error',
        ];
    }

    public function reputationCart(int $reputationId, ReputationShopCartDTO $cart): array
    {
        return $this->buyCart($cart, fn (int $id): string => route('reputation.delete_cart', ['id' => $reputationId, 'cartId' => $id]));
    }

    private function shopTabs(int $id, string $buy, bool $canSell = true, bool $selling = false): array
    {
        return [
            ['label' => __('Купить'), 'url' => $buy, 'active' => ! $selling],
            ...($canSell ? [['label' => __('Продать'), 'url' => route('shop.sell_item', ['id' => $id]), 'active' => $selling]] : []),
            ['label' => __('Выход'), 'url' => route('location'), 'exit' => true],
        ];
    }

    private function categories(iterable $categories, string $base, ?int $active): array
    {
        return collect($categories)->map(fn ($category): array => [
            'label' => (string) $category['name'],
            'url' => $base.'?'.http_build_query(['category_id' => $category['id']]),
            'active' => (int) $category['id'] === $active,
        ])->values()->all();
    }

    private function offer(User $user, ShopItem|ReputationShopItem $offer, ?int $reputationPoints = null): array
    {
        $availability = $this->availability($this->limits->availability($user, $offer));
        $minPoints = (int) ($offer->min_points ?? 0);
        $locked = $reputationPoints !== null && ($minPoints > $reputationPoints || ($availability['remaining'] ?? null) === 0);

        return [
            ...$this->item($offer->item),
            'shopItemId' => (int) $offer->id,
            'typeName' => $offer->item->getTypeName(),
            'price' => (int) $offer->price,
            'diamond' => (int) $offer->diamond,
            'requirements' => $this->requirements($offer->requirements),
            'availability' => $availability,
            'minReputationPoints' => $minPoints,
            'locked' => $locked,
        ];
    }

    private function availability(?array $value): ?array
    {
        if ($value === null) {
            return null;
        }

        return [
            'label' => $value['label'],
            'remaining' => $value['remaining'],
            'nextLabel' => $value['remaining'] === 0 && $value['available_at']
                ? __('commerce.purchase_available', ['date' => $value['available_at']->format('d.m.Y H:i')])
                : null,
        ];
    }

    private function description(?string $description): ?string
    {
        if ($description === null) {
            return null;
        }

        $paragraphs = preg_replace('~</(?:p|div|li)>|<br\s*/?>~i', "\n", $description);

        return trim(html_entity_decode(strip_tags($paragraphs), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function item(ShareItem $item): array
    {
        return [
            'itemId' => (int) $item->id,
            'name' => (string) $item->name,
            'color' => $item->rarity?->color() ?? '#666666',
            'image' => (string) $item->image,
            'infoUrl' => route('items.info.share', ['id' => $item->id]),
        ];
    }

    private function requirements(Collection $requirements, int $quantity = 1, array $owned = []): array
    {
        return $requirements->filter(fn ($requirement) => $requirement->item !== null)
            ->map(fn ($requirement): array => [
                ...$this->item($requirement->item),
                'id' => (int) $requirement->item->id,
                'quantity' => (int) $requirement->quantity * $quantity,
                'availableQuantity' => $owned[$requirement->item->id] ?? null,
            ])->values()->all();
    }

    private function buyCart(ShopCartDTO|ReputationShopCartDTO $cart, callable $deleteUrl, array $owned = []): array
    {
        $lines = $cart->getItems()->filter(fn ($line) => $line->shopItem?->item !== null)->map(function ($line) use ($cart, $deleteUrl, $owned): array {
            $offer = $line->shopItem;
            $price = $cart instanceof ShopCartDTO ? $cart->unitPrice((int) $offer->price) : (int) $offer->price;

            return [
                ...$this->item($offer->item),
                'key' => (int) $offer->id,
                'quantity' => (int) $line->quantity,
                'max' => 10_000,
                'linePrice' => format_money($price * $line->quantity),
                'lineDiamond' => format_money($offer->diamond * $line->quantity),
                'requirements' => $this->requirements($offer->requirements, (int) $line->quantity, $owned),
                'deleteUrl' => $deleteUrl($line->id),
            ];
        })->values()->all();

        $requirements = [];
        foreach ($lines as $line) {
            foreach ($line['requirements'] as $requirement) {
                $id = $requirement['id'];
                $quantity = ($requirements[$id]['quantity'] ?? 0) + $requirement['quantity'];
                $requirements[$id] = [...$requirement, 'quantity' => $quantity];
            }
        }

        return [
            'lines' => $lines,
            'totalPrice' => format_money($cart->getTotalPrice()),
            'totalDiamond' => format_money($cart->getTotalDiamond()),
            'requirements' => array_values($requirements),
            'discount' => $cart instanceof ShopCartDTO ? $cart->getDiscountPercent() : 0,
        ];
    }
}
