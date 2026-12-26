<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Modules\Share\Infrastructure\Persistence\Models\RecipeGroup;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareRecipe;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Вкладки рецептов профессии в мастерской: создание групп и привязка к ним рецептов. */
final class RecipeGroupController extends Controller
{
    public function store(Request $request, Skill $skill, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        $group = new RecipeGroup(['skill_id' => $skill->id, 'sort_order' => (int) RecipeGroup::query()->where('skill_id', $skill->id)->max('sort_order') + 1]);
        $translationEditor->fill($group, $request, ['name']);
        $group->save();

        return $this->back($skill, 'Вкладка создана.');
    }

    public function update(Request $request, Skill $skill, RecipeGroup $group, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        abort_unless((int) $group->skill_id === (int) $skill->id, 404);
        $data = $request->validate(['sort_order' => ['required', 'integer', 'min:0', 'max:65535']]);
        $translationEditor->fill($group, $request, ['name']);
        $group->sort_order = (int) $data['sort_order'];
        $group->save();

        return $this->back($skill, 'Вкладка сохранена.');
    }

    public function destroy(Skill $skill, RecipeGroup $group): RedirectResponse
    {
        abort_unless((int) $group->skill_id === (int) $skill->id, 404);
        // Рецепты группы не удаляются: внешний ключ обнуляет recipe_group_id, и они возвращаются в автоматические вкладки.
        $group->delete();

        return $this->back($skill, 'Вкладка удалена, её рецепты вернулись в автоматические вкладки.');
    }

    public function assign(Request $request, Skill $skill): RedirectResponse
    {
        $data = $request->validate([
            'recipe_group' => ['required', 'array'],
            'recipe_group.*' => ['nullable', 'integer'],
        ]);
        $groupIds = RecipeGroup::query()->where('skill_id', $skill->id)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $recipeIds = ShareRecipe::query()->whereHas('itemInfo', fn ($query) => $query->where('skill_id', $skill->id))
            ->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        DB::transaction(function () use ($data, $groupIds, $recipeIds): void {
            foreach ($data['recipe_group'] as $recipeId => $groupId) {
                abort_unless(in_array((int) $recipeId, $recipeIds, true), 422);
                $groupId = ($groupId === null || $groupId === '') ? null : (int) $groupId;
                abort_unless($groupId === null || in_array($groupId, $groupIds, true), 422);
                ShareRecipe::query()->whereKey((int) $recipeId)->update(['recipe_group_id' => $groupId]);
            }
        });

        return $this->back($skill, 'Вкладки рецептов сохранены.');
    }

    private function back(Skill $skill, string $message): RedirectResponse
    {
        return redirect()->route('admin.skill.recipes', $skill->id)->with('success', $message);
    }
}
