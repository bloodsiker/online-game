<?php

declare(strict_types=1);

namespace App\Modules\Structure\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Presentation\Http\Requests\ShopPurchaseLimitInput;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareAction;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareStructureCategory;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Shop\Application\UseCases\ReorderShopItems;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItem;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItemClass;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItemRequirement;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItemSet;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryRouteDuration;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseDeliveryRoute;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StructureController extends Controller
{
    private readonly AdminImageStorage $imageStorage;

    public function __construct(?AdminImageStorage $imageStorage = null)
    {
        $this->imageStorage = $imageStorage ?? new AdminImageStorage;
    }

    public function create(Request $request, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $data = $request->validate([
                'type' => ['required', 'string', 'in:'.implode(',', array_keys(Structure::TYPES))],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'npc_id' => ['nullable', 'integer', 'exists:npcs,id'],
                'reputation_id' => ['nullable', 'integer', 'exists:reputations,id', 'unique:structures,reputation_id'],
                'dungeon_id' => ['nullable', 'integer', 'exists:dungeons,id'],
                'warehouse_network_name' => ['nullable', 'string', 'max:100'],
                'warehouse_delivery_minutes' => ['sometimes', 'array'],
                'warehouse_delivery_minutes.*' => ['required', 'integer', 'min:10', 'max:60'],
            ]);

            $structure = new Structure;
            $translationEditor->fill($structure, $request, ['name', 'description']);
            $structure->type = $data['type'];
            $structure->is_active = $request->boolean('is_active', true);
            $structure->location_id = $data['location_id'] ?? null;
            $structure->npc_id = $data['npc_id'] ?? null;
            $structure->reputation_id = $data['reputation_id'] ?? null;
            $structure->dungeon_id = $data['dungeon_id'] ?? null;
            WarehouseNetwork::assign($structure, $data['warehouse_network_name'] ?? null);
            $this->applyImage($structure, $request);
            $structure->save();
            foreach ($data['warehouse_delivery_minutes'] ?? [] as $targetId => $minutes) {
                if (! ctype_digit((string) $targetId)) {
                    continue;
                }
                $linked = WarehouseNetwork::linkedWarehouses($structure)->whereKey((int) $targetId)->first();
                if ($linked) {
                    WarehouseDeliveryRoute::setMinutes($structure, $linked, (int) $minutes);
                }
            }

            return redirect()
                ->route('admin.structure.info', $structure->id)
                ->with('success', 'Построение создано.');
        }

        return view('admin.structures.create', ['warehouseNetworks' => WarehouseNetwork::query()->orderBy('name')->pluck('name')]);
    }

    public function list()
    {
        $listStructures = Structure::with(['location', 'npc'])
            ->withCount(['shopItems', 'actions'])
            ->orderByDesc('id')
            ->get();

        return view('admin.structures.list', compact('listStructures'));
    }

    public function info(Request $request, Structure $structure, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $data = $request->validate([
                'type' => ['required', 'string', 'in:'.implode(',', array_keys(Structure::TYPES))],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
                'npc_id' => ['nullable', 'integer', 'exists:npcs,id'],
                'reputation_id' => ['nullable', 'integer', 'exists:reputations,id', Rule::unique('structures', 'reputation_id')->ignore($structure->id)],
                'dungeon_id' => ['nullable', 'integer', 'exists:dungeons,id'],
                'warehouse_network_name' => ['nullable', 'string', 'max:100'],
                'warehouse_delivery_minutes' => ['sometimes', 'array'],
                'warehouse_delivery_minutes.*' => ['required', 'integer', 'min:10', 'max:60'],
            ]);
            $translationEditor->fill($structure, $request, ['name', 'description']);
            $structure->type = $data['type'];
            $structure->is_active = $request->boolean('is_active', true);
            $structure->location_id = $data['location_id'] ?? null;
            $structure->npc_id = $data['npc_id'] ?? null;
            $structure->reputation_id = $data['reputation_id'] ?? null;
            $structure->dungeon_id = $data['dungeon_id'] ?? null;
            if ($request->has('warehouse_network_name') || ! ($structure->isWarehouse() || $structure->isClanWarehouse())) {
                WarehouseNetwork::assign($structure, $data['warehouse_network_name'] ?? null);
            }
            $this->applyImage($structure, $request);
            $structure->save();
            foreach ($data['warehouse_delivery_minutes'] ?? [] as $targetId => $minutes) {
                if (! ctype_digit((string) $targetId) || ! ($structure->isWarehouse() || $structure->isClanWarehouse())) {
                    continue;
                }
                $linked = WarehouseNetwork::linkedWarehouses($structure)->whereKey((int) $targetId)->first();
                if ($linked) {
                    WarehouseDeliveryRoute::setMinutes($structure, $linked, (int) $minutes);
                }
            }

            return redirect()->back()->with('success', 'Сохранено.');
        }

        $structure->load([
            'location',
            'warehouseNetwork',
            'npc',
            'clanBossDungeon',
            'categories',
            'shopItems' => fn ($query) => $query->orderByDesc('sort_order')->orderBy('id'),
            'shopItems.item',
            'shopItems.category',
            'shopItems.requirements.item',
            'actions',
        ]);
        $allActions = ShareAction::orderBy('name->ru')->get();
        $allCategories = ShareStructureCategory::orderBy('name->ru')->get();
        $itemClasses = ShopItemClass::query()->orderBy('sort_order')->orderBy('id')->get();
        $itemSets = ShopItemSet::query()->orderBy('sort_order')->orderBy('id')->get();

        $warehouseNetworks = WarehouseNetwork::query()->orderBy('name')->pluck('name');
        $warehouseDeliveryRoutes = collect();
        if (($structure->isWarehouse() || $structure->isClanWarehouse()) && $structure->warehouse_network_id !== null) {
            $warehouseDeliveryRoutes = WarehouseNetwork::linkedWarehouses($structure)->with('location.map')->get()->map(function (Structure $linked) use ($structure): array {
                $minutes = WarehouseDeliveryRoute::minutesBetween($structure, $linked)
                    ?? (int) ceil(app(WarehouseDeliveryRouteDuration::class)->forStructures($structure, $linked) / 60);

                return [
                    'id' => (int) $linked->id,
                    'label' => ($linked->location?->map?->name ?? $linked->location?->name).' — '.$linked->name,
                    'minutes' => min(60, max(10, $minutes)),
                ];
            });
        }

        return view('admin.structures.info', compact('structure', 'allActions', 'allCategories', 'itemClasses', 'itemSets', 'warehouseNetworks', 'warehouseDeliveryRoutes'));
    }

    public function reorderShopItems(Request $request, Structure $structure, ReorderShopItems $reorder): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'min:1'],
            'item_ids' => ['present', 'array'],
            'item_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $reorder->execute(structure: $structure, categoryId: empty($data['category_id']) ? null : (int) $data['category_id'],
            ids: collect($data['item_ids'])->map(fn ($id): int => (int) $id));

        return redirect()->to(route('admin.structure.info', $structure->id).'#tab-shop')->with('success', 'Порядок товаров сохранён.');
    }

    public function infoShop(Request $request, Structure $structure): RedirectResponse
    {
        $categoryId = $request->integer('share_structure_category_id') ?: null;

        ShopItem::create([
            ...ShopPurchaseLimitInput::from($request),
            'min_reputation_points' => $request->validate(['min_reputation_points' => ['nullable', 'integer', 'min:0']])['min_reputation_points'] ?? 0,
            'structure_id' => $structure->id,
            'share_item_id' => (int) $request->input('share_item_id'),
            'share_structure_category_id' => $categoryId,
            'item_class_id' => $request->integer('item_class_id') ?: null,
            'item_set_id' => $request->integer('item_set_id') ?: null,
            'price' => (int) $request->input('price', 0),
            'diamond' => (int) $request->input('diamond', 0),
            'sort_order' => (int) $request->input('sort_order', 0),
        ]);

        if ($categoryId !== null) {
            $structure->categories()->syncWithoutDetaching([$categoryId]);
        }

        return redirect()->back()->with('success', 'Предмет добавлен.');
    }

    public function infoCategory(Request $request, Structure $structure, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        $categoryId = $request->integer('share_structure_category_id');

        if ($request->filled('name') || $request->filled('translations.uk.name')) {
            $categoryName = trim((string) $request->input('name'));
            $category = $categoryName !== ''
                ? ShareStructureCategory::query()->where('name->ru', $categoryName)->first()
                : null;
            if ($category === null) {
                $category = new ShareStructureCategory;
                $translationEditor->fill($category, $request, ['name']);
                $category->is_active = true;
                $category->save();
            }
            $categoryId = (int) $category->id;
        }

        if ($categoryId > 0) {
            $structure->categories()->syncWithoutDetaching([$categoryId]);
        }

        return redirect()->back()->with('success', 'Категория добавлена.');
    }

    /** Добавляет значение справочника «Класс» или «Комплект» для фильтров магазина. */
    public function infoShopTag(Request $request, Structure $structure): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:class,set'],
            'name' => ['required', 'string', 'max:100'],
            'name_uk' => ['nullable', 'string', 'max:100'],
        ]);
        $model = $data['type'] === 'class' ? new ShopItemClass : new ShopItemSet;
        $name = trim($data['name']);
        if ($model::query()->where('name->ru', $name)->exists()) {
            return redirect()->back()->with('success', 'Такое значение уже есть.');
        }
        $model->name = ['ru' => $name, 'uk' => trim((string) ($data['name_uk'] ?? '')) ?: $name];
        $model->sort_order = (int) $model::query()->max('sort_order') + 10;
        $model->save();

        return redirect()->back()->with('success', 'Значение справочника добавлено.');
    }

    public function infoCategoryDelete(Structure $structure, ShareStructureCategory $category): RedirectResponse
    {
        $structure->shopItems()
            ->where('share_structure_category_id', $category->id)
            ->update(['share_structure_category_id' => null]);
        $structure->categories()->detach($category->id);

        return redirect()->back()->with('success', 'Категория убрана из магазина.');
    }

    public function infoShopDeleteItem(Structure $structure, ShareItem $item): RedirectResponse
    {
        ShopItem::where('structure_id', $structure->id)
            ->where('share_item_id', $item->id)
            ->delete();

        return redirect()->back()->with('success', 'Предмет удалён.');
    }

    public function infoShopUpdate(Request $request, Structure $structure, ShopItem $shopItem): RedirectResponse
    {
        if ((int) $shopItem->structure_id !== (int) $structure->id) {
            abort(404);
        }

        $shopItem->fill(ShopPurchaseLimitInput::from($request));
        $shopItem->min_reputation_points = $request->validate(['min_reputation_points' => ['nullable', 'integer', 'min:0']])['min_reputation_points'] ?? 0;
        $shopItem->price = max(0, (int) $request->input('price', 0));
        $shopItem->diamond = max(0, (int) $request->input('diamond', 0));
        $shopItem->sort_order = (int) $request->input('sort_order', 0);
        $categoryId = $request->integer('share_structure_category_id') ?: null;
        if ($categoryId !== null) {
            abort_unless(
                $structure->categories()->whereKey($categoryId)->exists(),
                422,
                'Категория не подключена к этому магазину.',
            );
        }
        $shopItem->share_structure_category_id = $categoryId;
        $shopItem->item_class_id = $request->integer('item_class_id') ?: null;
        $shopItem->item_set_id = $request->integer('item_set_id') ?: null;
        $shopItem->save();

        return redirect()->back()->with('success', 'Товар обновлён.');
    }

    public function infoShopAddRequirement(Request $request, Structure $structure, ShopItem $shopItem): RedirectResponse
    {
        $this->ensureShopItemBelongsToStructure($structure, $shopItem);

        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $requirement = $shopItem->requirements()->firstOrNew([
            'share_item_id' => (int) $data['share_item_id'],
        ]);
        $requirement->quantity = (int) $data['quantity'];
        $requirement->save();

        return redirect()->back()->with('success', 'Предмет добавлен в стоимость товара.');
    }

    public function infoShopDeleteRequirement(
        Structure $structure,
        ShopItem $shopItem,
        ShopItemRequirement $requirement,
    ): RedirectResponse {
        $this->ensureShopItemBelongsToStructure($structure, $shopItem);
        abort_unless((int) $requirement->shop_item_id === (int) $shopItem->id, 404);

        $requirement->delete();

        return redirect()->back()->with('success', 'Предмет убран из стоимости товара.');
    }

    public function infoAction(Request $request, Structure $structure): RedirectResponse
    {
        $data = $request->validate([
            'share_action_id' => ['required', 'integer', 'exists:share_actions,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $structure->actions()->syncWithoutDetaching([
            (int) $data['share_action_id'] => ['is_active' => $request->boolean('is_active', true)],
        ]);

        return redirect()->back()->with('success', 'Действие добавлено.');
    }

    public function updateAction(Request $request, Structure $structure, ShareAction $action): RedirectResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        abort_unless($structure->actions()->whereKey($action->id)->exists(), 404);
        $structure->actions()->updateExistingPivot($action->id, ['is_active' => (bool) $data['is_active']]);

        return redirect()->back()->with('success', 'Состояние действия сохранено.');
    }

    public function infoActionDelete(Structure $structure, ShareAction $action): RedirectResponse
    {
        $structure->actions()->detach($action->id);

        return redirect()->back()->with('success', 'Действие удалено.');
    }

    private function applyImage(Structure $structure, Request $request): void
    {
        if ($request->hasFile('image')) {
            $oldImage = $structure->getRawOriginal('image');
            $structure->image = $this->imageStorage->storeOnPublicDisk($request->file('image'), 'structure');
            $this->deleteStorageImage($oldImage);
        } elseif ($request->boolean('delete_image')) {
            $this->deleteStorageImage($structure->getRawOriginal('image'));
            $structure->image = null;
        }
    }

    private function ensureShopItemBelongsToStructure(Structure $structure, ShopItem $shopItem): void
    {
        abort_unless((int) $shopItem->structure_id === (int) $structure->id, 404);
    }
}
