<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Одна из карт сокровищницы для редкости руны: подземелье, клетка двери в зал и печати. */
final class GodTreasuryMap extends Model
{
    protected $table = 'god_treasury_maps';

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function tier(): BelongsTo
    {
        return $this->belongsTo(GodTreasuryTier::class, 'tier_id');
    }

    public function dungeon(): BelongsTo
    {
        return $this->belongsTo(Dungeon::class, 'dungeon_id');
    }

    public function door(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'door_location_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(GodTreasuryMechanismSlot::class, 'map_id')->orderBy('id');
    }
}
