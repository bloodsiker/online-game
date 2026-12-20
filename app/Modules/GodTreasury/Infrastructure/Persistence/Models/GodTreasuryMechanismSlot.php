<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GodTreasuryMechanismSlot extends Model
{
    protected $table = 'god_treasury_mechanism_slots';

    protected $guarded = [];

    protected $casts = ['name' => 'array'];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function displayName(): string
    {
        $name = (array) $this->name;

        return (string) ($name[app()->getLocale()] ?? $name['ru'] ?? '');
    }
}
