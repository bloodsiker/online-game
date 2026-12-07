<?php

declare(strict_types=1);

namespace App\Modules\HolidayGift\Infrastructure;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class HolidayGiftCampaign extends Model
{
    protected $fillable = ['name', 'description', 'enabled', 'starts_at', 'ends_at', 'opens_at'];

    protected $casts = [
        'enabled' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'opens_at' => 'datetime',
    ];

    public function options(): BelongsToMany
    {
        return $this->belongsToMany(ShareItem::class, 'holiday_gift_options', 'campaign_id')->orderBy('share_items.id');
    }

    public function points(): BelongsToMany
    {
        return $this->belongsToMany(Structure::class, 'holiday_gift_points', 'campaign_id');
    }

    public function scopeAvailableAt(Builder $query, int $structureId): Builder
    {
        $now = now();

        return $query->where('enabled', true)->where('starts_at', '<=', $now)->where('ends_at', '>', $now)
            ->whereHas('points', fn (Builder $points) => $points->whereKey($structureId));
    }
}
