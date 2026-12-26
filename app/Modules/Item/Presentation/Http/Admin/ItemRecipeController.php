<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Share\Application\UseCases\Admin\ReorderRecipeIngredients;
use App\Modules\Share\Domain\Enums\RecipeUnlockType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareRecipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Админка предмета-рецепта: ингредиенты, их порядок и результаты крафта. */
class ItemRecipeController extends Controller
{
    public function updateRecipe(Request $request, ShareRecipe $recipe): RedirectResponse
    {
        $data = $request->validate([
            'kraft_item_id' => ['nullable', 'integer', 'exists:share_items,id'],
            'is_random_result' => ['nullable', 'boolean'],
            'percent' => ['required', 'integer', 'min:0', 'max:100'],
            'unlock_type' => ['required', 'string', 'in:'.implode(',', array_column(RecipeUnlockType::cases(), 'value'))],
        ]);

        $recipe->is_random_result = (bool) ($data['is_random_result'] ?? false);
        // kraft_item_id осмыслен только для детерминированного рецепта - для
        // пула результат берётся из share_recipe_results (resultPool()).
        $recipe->kraft_item_id = $recipe->is_random_result ? null : ($data['kraft_item_id'] ?? null);
        $recipe->percent = $data['percent'];
        $recipe->unlock_type = RecipeUnlockType::from($data['unlock_type']);
        $recipe->save();

        return redirect()->back()->with('success', 'Рецепт обновлён.');
    }

    public function addItemToRecipe(Request $request, ShareRecipe $recipe): RedirectResponse
    {
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'count' => ['sometimes', 'integer', 'min:1', 'max:2147483647'],
        ]);
        DB::transaction(function () use ($recipe, $data): void {
            ShareRecipe::whereKey($recipe->id)->lockForUpdate()->firstOrFail();
            $position = (int) DB::table('share_recipe_has_items')->where('share_recipe_id', $recipe->id)->max('sort_order') + 1;
            $recipe->items()->attach((int) $data['share_item_id'], ['count' => (int) ($data['count'] ?? 1), 'sort_order' => $position]);
        });

        return redirect()->back()->with('success', 'Ресурс добавлен.');
    }

    public function updateIngredientOrder(Request $request, ShareRecipe $recipe, ReorderRecipeIngredients $reorder): RedirectResponse
    {
        $data = $request->validate([
            'ingredient_ids' => ['present', 'array'],
            'ingredient_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);
        $reorder->execute(recipe: $recipe, ids: collect($data['ingredient_ids'])->map(fn ($id): int => (int) $id));

        return redirect()->back()->with('success', 'Порядок ингредиентов сохранён.');
    }

    public function updateIngredientInRecipe(Request $request, ShareRecipe $recipe, ShareItem $item): RedirectResponse
    {
        abort_unless($recipe->items()->whereKey($item->id)->exists(), 404);
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ]);
        $recipe->items()->updateExistingPivot($item->id, ['count' => (int) $data['count']]);

        return redirect()->back()->with('success', 'Количество ингредиента обновлено.');
    }

    public function deleteItemInRecipe(Request $request, ShareRecipe $recipe, ShareItem $item): RedirectResponse
    {
        $recipe->items()->detach($item->id);

        return redirect()->back()->with('success', 'Ресурс удалён.');
    }

    public function addResultToRecipe(Request $request, ShareRecipe $recipe): RedirectResponse
    {
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'chance' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $recipe->resultPool()->syncWithoutDetaching([
            (int) $data['share_item_id'] => ['chance' => (int) $data['chance']],
        ]);

        return redirect()->back()->with('success', 'Предмет добавлен в пул результата.');
    }

    public function updateResultInRecipe(Request $request, ShareRecipe $recipe, ShareItem $item): RedirectResponse
    {
        abort_unless($recipe->resultPool()->whereKey($item->id)->exists(), 404);
        $data = $request->validate([
            'chance' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);
        $recipe->resultPool()->updateExistingPivot($item->id, ['chance' => (int) $data['chance']]);

        return redirect()->back()->with('success', 'Вес предмета в пуле обновлён.');
    }

    public function deleteResultInRecipe(Request $request, ShareRecipe $recipe, ShareItem $item): RedirectResponse
    {
        $recipe->resultPool()->detach($item->id);

        return redirect()->back()->with('success', 'Предмет удалён из пула результата.');
    }
}
