<?php

declare(strict_types=1);

namespace App\Modules\ItemAssembly\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\ItemAssembly\Application\Services\ComboCube;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ComboCubeController extends Controller
{
    public function show(Request $request, int $id, ComboCube $cube, ItemTooltipCollector $tooltips): View
    {
        return view('item::combo-cube', [
            'page' => $this->state($request, $id, $cube, $tooltips) + [
                'action' => route('items.combo-cube.transform', $id),
                'slots' => ComboCube::SLOTS,
                'modal' => $request->boolean('modal'),
            ],
        ]);
    }

    public function transform(Request $request, int $id, ComboCube $cube, ItemTooltipCollector $tooltips): JsonResponse
    {
        $data = $request->validate([
            'ingredients' => ['required', 'array', 'list', 'min:1', 'max:'.ComboCube::SLOTS],
            'ingredients.*' => ['required', 'array:id,count'],
            'ingredients.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'ingredients.*.count' => ['required', 'integer', 'between:1,1000000'],
        ]);
        $result = $cube->transform($request->user(), $id, $data['ingredients']);

        return response()->json([
            'result' => $result,
            'state' => $this->state($request, $id, $cube, $tooltips),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function state(Request $request, int $id, ComboCube $cube, ItemTooltipCollector $tooltips): array
    {
        $inventory = $cube->inventory($request->user(), $id);
        $recipes = $cube->recipes($inventory);
        // Тултипы шаблонов предметов из рецептов — с префиксом «s», чтобы не пересечься с id предметов рюкзака.
        $recipeItemIds = collect($recipes)->flatMap(static fn (array $recipe): array => [
            ...array_column($recipe['rewards'], 'shareItemId'), ...array_column($recipe['components'], 'shareItemId'),
        ])->unique()->values();
        $tooltips->collectFrom(new ItemModelTooltipStrategy($inventory->pluck('item')));
        if ($recipeItemIds->isNotEmpty()) {
            $tooltips->collectFrom(new ShareItemTooltipStrategy(ShareItem::query()->whereKey($recipeItemIds)->get(), 's'));
        }

        return [
            'items' => $inventory->map(static function (Backpack $slot): array {
                $item = $slot->item;

                return [
                    'id' => (int) $slot->id,
                    'itemId' => (int) $item->id,
                    'shareItemId' => (int) $item->share_item_id,
                    'name' => $item->getName().($item->upgrade_lvl > 0 ? ' +'.$item->upgrade_lvl : ''),
                    'image' => $item->itemInfo->image,
                    'count' => (int) $slot->count,
                ];
            })->values()->all(),
            'tooltips' => $tooltips->all(),
            'recipes' => $recipes,
        ];
    }
}
