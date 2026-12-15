<?php

declare(strict_types=1);

namespace App\Modules\Location\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Точка ловушки: для mode=points — переход (локация + направление/целевая локация),
 * для зональных режимов — локация из списка зоны (direction и to_location_id пустые).
 *
 * @property int $id
 * @property int $location_trap_id
 * @property int $location_id
 * @property string|null $direction
 * @property int|null $to_location_id
 */
class LocationTrapPoint extends Model
{
    protected $fillable = ['location_trap_id', 'location_id', 'direction', 'to_location_id'];

    public function trap(): BelongsTo
    {
        return $this->belongsTo(LocationTrap::class, 'location_trap_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }
}
