<?php

declare(strict_types=1);

namespace App\Modules\Location\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Текущий блуждающий очаг ловушки (mode=rotating): здесь ловушка действует до expires_at.
 *
 * @property int $id
 * @property int $location_trap_id
 * @property int $location_id
 * @property Carbon $expires_at
 */
class LocationTrapHotspot extends Model
{
    public $timestamps = false;

    protected $fillable = ['location_trap_id', 'location_id', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
