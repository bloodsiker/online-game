<?php

declare(strict_types=1);

namespace App\Modules\Item\Infrastructure\Persistence\Models;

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
}
