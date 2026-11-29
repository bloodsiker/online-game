<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Application\UseCases;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Shop\Application\DTOs\ShopBuyPageDTO;
use App\Modules\Structure\Shop\Application\DTOs\ShopFilterDTO;
use App\Modules\Structure\Shop\Application\Mappers\ShopBuyPageViewMapper;
use App\Modules\Structure\Shop\Application\Services\ShopCartService;
use App\Modules\Structure\Shop\Application\Services\ShopItemFilter;
use App\Modules\Structure\Shop\Application\Services\StructureShopAccessService;
use App\Modules\Structure\Shop\Domain\Contracts\ShopReadRepository;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItemClass;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItemSet;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

class GetBuyPage
{
    public function __construct(
        private readonly ShopReadRepository $readRepository,
        private readonly ShopBuyPageViewMapper $mapper,
        private readonly ShopCartService $shopCartService,
        private readonly StructureShopAccessService $access = new StructureShopAccessService,
        private readonly ShopItemFilter $itemFilter = new ShopItemFilter,
    ) {}

    public function execute(
        User $user,
        int $shopId,
        ?int $categoryId = null,
        string $expectedType = Structure::TYPE_SHOP,
        ShopFilterDTO $filter = new ShopFilterDTO,
    ): ShopBuyPageDTO {
        $shop = $this->readRepository->findStructureOrFail($shopId);
        abort_unless($shop->type === $expectedType, 404);
        abort_unless($this->access->canVisit($user, $shop), 403, __('commerce.shop_requires_npc'));
        $categories = $shop->categories;

        $activeCategoryId = $categories->isNotEmpty()
            ? ($categoryId ?? $categories->first()->id)
            : null;

        $items = $this->readRepository->getShopItems($shop->id, $activeCategoryId);
        $cart = $this->shopCartService->getCart($user, $shop->id);
        // Требования и товаров категории, и всего в корзине (корзина бывает из других категорий)
        $requirementItemIds = $items
            ->flatMap(static fn ($item) => $item->requirements->pluck('share_item_id'))
            ->merge($cart->getItems()->flatMap(static fn ($line) => $line->shopItem->requirements->pluck('share_item_id')))
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $backpackShareItemCounts = $this->readRepository->getBackpackShareItemCounts(
            (int) $user->id,
            $requirementItemIds,
        );

        // Класс и комплект действуют только в категории, где такие значения есть:
        // фильтр хранится в сессии и иначе скрыл бы товары других категорий.
        $classOptions = $this->tagOptions($items->pluck('itemClass'));
        $setOptions = $this->tagOptions($items->pluck('itemSet'));
        $filter = $filter->withTags(
            $this->validTag($filter->classId, $classOptions),
            $this->validTag($filter->setId, $setOptions),
        );

        $page = $this->mapper->map(
            $user,
            $shop,
            $items,
            $categories,
            $activeCategoryId,
            $cart,
            $backpackShareItemCounts,
        );

        $playerLevel = (int) ($user->player?->lvl ?? 0);

        return new ShopBuyPageDTO(
            shopId: $page->shopId,
            shopType: $page->shopType,
            shopName: $page->shopName,
            shopDescription: $page->shopDescription,
            money: $page->money,
            diamonds: $page->diamonds,
            items: $this->itemFilter->apply(
                items: $page->items,
                filter: $filter,
                playerLevel: $playerLevel,
                reputationPoints: $this->access->reputationPoints($user, $shop),
                money: $page->money,
                diamonds: $page->diamonds,
            ),
            categories: $page->categories,
            activeCategoryId: $page->activeCategoryId,
            cart: $page->cart,
            itemTooltipScript: $page->itemTooltipScript,
            filter: $filter,
            totalItemsCount: count($page->items),
            playerLevel: $playerLevel,
            ownedRequirementCounts: collect($backpackShareItemCounts)->map(static fn ($count): int => (int) $count)->all(),
            classOptions: $classOptions,
            setOptions: $setOptions,
        );
    }

    /**
     * Значения фильтра, реально присутствующие в категории (по порядку справочника).
     *
     * @param  Collection<int, ShopItemClass|ShopItemSet|null>  $tags
     * @return list<array{id: int, name: string}>
     */
    private function tagOptions(Collection $tags): array
    {
        return $tags->filter()->unique('id')
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])
            ->map(static fn ($tag): array => ['id' => (int) $tag->id, 'name' => (string) $tag->name])
            ->values()
            ->all();
    }

    /** @param  list<array{id: int, name: string}>  $options */
    private function validTag(?int $id, array $options): ?int
    {
        return $id !== null && in_array($id, array_column($options, 'id'), true) ? $id : null;
    }
}
