<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareStructureCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopItem extends Model
{
    use HasFactory;

    protected $fillable = ['min_reputation_points', 'purchase_limit_quantity', 'purchase_limit_period_seconds', 'structure_id', 'share_item_id', 'share_structure_category_id', 'item_class_id', 'item_set_id', 'price', 'diamond', 'sort_order'];

    protected $attributes = [
        'price' => 0,
        'diamond' => 0,
        'sort_order' => 0,
    ];

    protected $casts = [
        'purchase_limit_quantity' => 'integer', 'purchase_limit_period_seconds' => 'integer',
        'price' => 'integer',
        'diamond' => 'integer',
        'sort_order' => 'integer',
    ];

    public function requirements(): HasMany
    {
        return $this->hasMany(ShopItemRequirement::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'share_item_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ShareStructureCategory::class, 'share_structure_category_id');
    }

    public function itemClass(): BelongsTo
    {
        return $this->belongsTo(ShopItemClass::class, 'item_class_id');
    }

    public function itemSet(): BelongsTo
    {
        return $this->belongsTo(ShopItemSet::class, 'item_set_id');
    }
}
