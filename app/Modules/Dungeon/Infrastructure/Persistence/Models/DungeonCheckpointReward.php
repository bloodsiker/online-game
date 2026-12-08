<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Предмет (сундук/трофей) за этаж N бесконечного данжа: N кратно every_waves и N в [wave_from; wave_to]. */
class DungeonCheckpointReward extends Model
{
    protected $fillable = ['dungeon_id', 'every_waves', 'wave_from', 'wave_to', 'share_item_id', 'amount', 'drop_chance'];

    protected $casts = [
        'drop_chance' => 'float',
        'every_waves' => 'integer',
        'wave_from' => 'integer',
        'wave_to' => 'integer',
        'amount' => 'integer',
    ];

    public function shareItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'share_item_id');
    }

    public function appliesTo(int $wave): bool
    {
        return $this->every_waves > 0
            && $wave % $this->every_waves === 0
            && $wave >= $this->wave_from
            && ($this->wave_to === null || $wave <= $this->wave_to);
    }
}
