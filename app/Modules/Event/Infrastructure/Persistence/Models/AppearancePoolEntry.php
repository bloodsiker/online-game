<?php

declare(strict_types=1);

namespace App\Modules\Event\Infrastructure\Persistence\Models;

use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppearancePoolEntry extends Model
{
    protected $guarded = [];

    protected $casts = ['quantity' => 'integer', 'quantity_max' => 'integer', 'weight' => 'integer'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(AppearanceEvent::class, 'appearance_event_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'share_item_id');
    }

    public function monster(): BelongsTo
    {
        return $this->belongsTo(Monster::class, 'monster_id');
    }
}
