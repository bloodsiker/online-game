<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class GodTreasuryTier extends Model
{
    protected $table = 'god_treasury_tiers';

    protected $guarded = [];

    public function rune(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'rune_share_item_id');
    }

    public function charged(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'charged_share_item_id');
    }

    public function chest(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'chest_share_item_id');
    }

    public function maps(): HasMany
    {
        return $this->hasMany(GodTreasuryMap::class, 'tier_id')->orderBy('id');
    }
}
