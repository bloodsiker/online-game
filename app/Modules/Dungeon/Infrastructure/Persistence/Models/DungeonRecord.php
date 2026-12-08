<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence\Models;

use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Лучшая глубина игрока в бесконечном данже за неделю (отдельно соло и группа). */
class DungeonRecord extends Model
{
    protected $fillable = ['dungeon_id', 'user_id', 'week_start', 'is_group', 'best_wave', 'party_size', 'achieved_at', 'reward_place', 'rewarded_at'];

    protected $casts = [
        'week_start' => 'date',
        'is_group' => 'boolean',
        'achieved_at' => 'datetime',
        'rewarded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
