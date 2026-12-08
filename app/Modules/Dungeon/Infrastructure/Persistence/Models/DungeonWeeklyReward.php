<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Приз за место в недельном рейтинге бесконечного данжа. */
class DungeonWeeklyReward extends Model
{
    protected $fillable = ['dungeon_id', 'is_group', 'place', 'share_item_id', 'amount', 'diamond'];

    protected $casts = [
        'is_group' => 'boolean',
        'place' => 'integer',
        'amount' => 'integer',
        'diamond' => 'integer',
    ];

    public function shareItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class);
    }
}
