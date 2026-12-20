<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GodTreasurySettings extends Model
{
    protected $table = 'god_treasury_settings';

    protected $guarded = [];

    public static function current(): ?self
    {
        return self::query()->first();
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'hall_location_id');
    }

    public function spark(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'spark_share_item_id');
    }
}
