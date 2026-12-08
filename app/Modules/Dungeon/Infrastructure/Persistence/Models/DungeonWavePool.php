<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence\Models;

use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Моб из пула бесконечного данжа для диапазона волн [wave_from; wave_to], wave_to = null — без верхней границы. */
class DungeonWavePool extends Model
{
    protected $fillable = ['dungeon_id', 'wave_from', 'wave_to', 'monster_id', 'weight', 'is_boss', 'aggression'];

    protected $casts = [
        'is_boss' => 'boolean',
        'weight' => 'integer',
        'aggression' => 'integer',
    ];

    public function monster(): BelongsTo
    {
        return $this->belongsTo(Monster::class);
    }

    public function scopeForWave(Builder $query, int $wave): Builder
    {
        return $query->where('wave_from', '<=', $wave)
            ->where(fn (Builder $range): Builder => $range->whereNull('wave_to')->orWhere('wave_to', '>=', $wave));
    }
}
