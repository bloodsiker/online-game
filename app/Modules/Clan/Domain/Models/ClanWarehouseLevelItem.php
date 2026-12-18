<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clan_warehouse_level_id
 * @property int $share_item_id
 * @property int $count
 */
class ClanWarehouseLevelItem extends Model
{
    protected $fillable = ['clan_warehouse_level_id', 'share_item_id', 'count'];

    protected $casts = ['share_item_id' => 'integer', 'count' => 'integer'];

    public function shareItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'share_item_id');
    }
}
