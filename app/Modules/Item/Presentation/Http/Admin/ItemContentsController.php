<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Админка состава предмета: содержимое сундука/подарка и материалы заточки и апгрейда редкости. */
class ItemContentsController extends Controller
{
    public function saveArtifactUpgrade(Request $request, ShareItem $item): RedirectResponse
    {
        abort_unless($item->type === ShareItemType::ARTIFACT, 404);
        $data = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'gold_cost' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $item->artifactUpgradeConfig()->updateOrCreate(['share_item_id' => $item->id], $data);

        return redirect()->to(route('admin.item.info', $item->id).'#tab-artifact-upgrade')->with('success', 'Настройки заточки сохранены.');
    }

    public function addArtifactUpgradeMaterial(Request $request, ShareItem $item): RedirectResponse
    {
        abort_unless($item->type === ShareItemType::ARTIFACT, 404);
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id', 'not_in:'.$item->id],
            'count' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
        $config = $item->artifactUpgradeConfig()->firstOrCreate(['share_item_id' => $item->id]);
        $config->materials()->syncWithoutDetaching([(int) $data['share_item_id'] => ['count' => (int) $data['count']]]);

        return redirect()->to(route('admin.item.info', $item->id).'#tab-artifact-upgrade')->with('success', 'Материал сохранён.');
    }

    public function deleteArtifactUpgradeMaterial(ShareItem $item, ShareItem $material): RedirectResponse
    {
        abort_unless($item->type === ShareItemType::ARTIFACT, 404);
        $item->artifactUpgradeConfig?->materials()->detach($material->id);

        return redirect()->to(route('admin.item.info', $item->id).'#tab-artifact-upgrade')->with('success', 'Материал удалён.');
    }

    public function addRarityUpgradeMaterial(Request $request, ShareItem $item): RedirectResponse
    {
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'count' => ['required', 'integer', 'min:1', 'max:999999'],
        ]);

        $item->rarityUpgradeMaterials()->syncWithoutDetaching([
            (int) $data['share_item_id'] => ['count' => (int) $data['count']],
        ]);

        return redirect()->back()->with('success', 'Материал для апгрейда добавлен.');
    }

    public function deleteRarityUpgradeMaterial(ShareItem $item, ShareItem $material): RedirectResponse
    {
        $item->rarityUpgradeMaterials()->detach($material->id);

        return redirect()->back()->with('success', 'Материал для апгрейда удалён.');
    }

    public function addChestContent(Request $request, ShareItem $item): RedirectResponse
    {
        $this->ensureContentsSupported($item);
        $data = $this->validateChestContent($request, $item, includeItem: true);
        $containedItemId = (int) $data['share_item_id'];

        if ($containedItemId === (int) $item->id) {
            return redirect()->back()->with('error', 'Предмет нельзя добавить в собственное содержимое.');
        }

        $item->itemHasItems()->syncWithoutDetaching([
            $containedItemId => $this->chestContentPivot($data),
        ]);

        return redirect()->back()->with('success', 'Предмет добавлен.');
    }

    public function updateChestContent(Request $request, ShareItem $item, ShareItem $containedItem): RedirectResponse
    {
        $this->ensureContentsSupported($item);
        abort_unless($item->itemHasItems()->whereKey($containedItem->id)->exists(), 404);

        $data = $this->validateChestContent($request, $item);
        $item->itemHasItems()->updateExistingPivot($containedItem->id, $this->chestContentPivot($data));

        return redirect()->back()->with('success', 'Параметры предмета обновлены.');
    }

    public function deleteChestContent(ShareItem $item, ShareItem $containedItem): RedirectResponse
    {
        $this->ensureContentsSupported($item);
        $item->itemHasItems()->detach($containedItem->id);

        return redirect()->back()->with('success', 'Предмет удалён.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    /** @return array{share_item_id?: int|string, drop_chance: int|string, min_count: int|string, max_count: int|string} */
    private function validateChestContent(Request $request, ShareItem $parent, bool $includeItem = false): array
    {
        if ($parent->type === ShareItemType::HOLIDAY_GIFT) {
            $rules = ['quantity' => ['required', 'integer', 'min:1', 'max:10000']];
            if ($includeItem) {
                $rules['share_item_id'] = [
                    'required', 'integer',
                    Rule::exists('share_items', 'id')->whereNotIn('type', [ShareItemType::HOLIDAY_GIFT->value]),
                ];
            }
            $data = $request->validate($rules);

            return $data + ['drop_chance' => 100, 'min_count' => $data['quantity'], 'max_count' => $data['quantity']];
        }

        $rules = [
            'drop_chance' => ['required', 'integer', 'between:0,100'],
            'min_count' => ['required', 'integer', 'min:1', 'max:999999'],
            'max_count' => ['required', 'integer', 'min:1', 'max:999999', 'gte:min_count'],
        ];

        if ($includeItem) {
            $rules['share_item_id'] = ['required', 'integer', 'exists:share_items,id'];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array{drop_chance: int|string, min_count: int|string, max_count: int|string}  $data
     * @return array{drop_chance: int, min_count: int, max_count: int}
     */
    private function chestContentPivot(array $data): array
    {
        return [
            'drop_chance' => (int) $data['drop_chance'],
            'min_count' => (int) $data['min_count'],
            'max_count' => (int) $data['max_count'],
        ];
    }

    private function ensureContentsSupported(ShareItem $item): void
    {
        abort_unless(in_array($item->type, [ShareItemType::CHEST, ShareItemType::RESOURCE, ShareItemType::HOLIDAY_GIFT], true), 404);
    }
}
