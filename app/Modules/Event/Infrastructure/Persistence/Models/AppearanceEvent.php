<?php

declare(strict_types=1);

namespace App\Modules\Event\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class AppearanceEvent extends Model
{
    protected $fillable = ['name', 'type', 'duration_minutes', 'map_ids', 'auto_start_enabled', 'repeat_min_minutes', 'repeat_max_minutes'];

    protected $casts = [
        'map_ids' => 'array', 'auto_start_enabled' => 'boolean',
        'repeat_min_minutes' => 'integer', 'repeat_max_minutes' => 'integer', 'next_start_at' => 'datetime',
    ];

    public function poolEntries(): HasMany
    {
        return $this->hasMany(AppearancePoolEntry::class)->orderBy('id');
    }

    public function messageVariants(): HasMany
    {
        return $this->hasMany(AppearanceMessageVariant::class)->orderBy('id');
    }
}
