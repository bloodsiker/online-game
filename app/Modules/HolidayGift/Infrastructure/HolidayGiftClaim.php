<?php

declare(strict_types=1);

namespace App\Modules\HolidayGift\Infrastructure;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class HolidayGiftClaim extends Model
{
    public $timestamps = false;

    protected $fillable = ['campaign_id', 'user_id', 'structure_id', 'item_id', 'gift_name', 'claimed_at', 'opened_at'];

    protected $casts = ['claimed_at' => 'datetime', 'opened_at' => 'datetime'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(HolidayGiftCampaign::class, 'campaign_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
