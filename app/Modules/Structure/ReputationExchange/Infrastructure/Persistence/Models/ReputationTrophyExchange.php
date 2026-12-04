<?php

declare(strict_types=1);

namespace App\Modules\Structure\ReputationExchange\Infrastructure\Persistence\Models;

use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReputationTrophyExchange extends Model
{
    protected $guarded = [];

    public function shareItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class);
    }

    public function reputation(): BelongsTo
    {
        return $this->belongsTo(Reputation::class);
    }

    public function rewardItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'reward_share_item_id');
    }
}
