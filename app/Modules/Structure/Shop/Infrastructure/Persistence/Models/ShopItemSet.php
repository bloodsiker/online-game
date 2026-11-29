<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use Illuminate\Database\Eloquent\Model;

/** Комплект предметов в магазине. */
class ShopItemSet extends Model
{
    use HasLegacyTranslations;

    public $translatable = ['name'];

    protected $table = 'shop_item_sets';

    protected $fillable = ['name', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];
}
