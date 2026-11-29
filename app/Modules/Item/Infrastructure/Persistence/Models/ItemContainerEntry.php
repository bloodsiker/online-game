<?php

declare(strict_types=1);

namespace App\Modules\Item\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ItemContainerEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['container_item_id', 'item_id', 'count'];

    protected $casts = ['count' => 'integer'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Контейнер можно передать/сдать на склад, только если это разрешено всему его содержимому. */
    public static function contentsAllow(int $containerItemId, string $flag): bool
    {
        return ! self::query()->where('container_item_id', $containerItemId)
            ->whereHas('item.itemInfo', fn (Builder $query) => $query->where($flag, false))
            ->exists();
    }
}
