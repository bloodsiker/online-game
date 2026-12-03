<?php

declare(strict_types=1);

namespace App\Modules\Share\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Вкладка рецептов профессии в мастерской. Рецепты без группы показываются во вкладках
 * «по типу результата», как раньше (см. ToolWorkshopController::recipeGroups()).
 *
 * @property int $id
 * @property int $skill_id
 * @property int $sort_order
 */
class RecipeGroup extends Model
{
    use HasLegacyTranslations;

    public $translatable = ['name'];

    protected $fillable = ['skill_id', 'name', 'sort_order'];

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ShareRecipe::class, 'recipe_group_id');
    }
}
