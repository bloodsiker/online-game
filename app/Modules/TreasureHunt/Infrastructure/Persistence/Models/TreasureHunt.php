<?php

declare(strict_types=1);

namespace App\Modules\TreasureHunt\Infrastructure\Persistence\Models;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Share\Infrastructure\Persistence\SchemaTables;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreasureHunt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'activated_at' => 'datetime', 'started_at' => 'datetime', 'completes_at' => 'datetime',
        'expires_at' => 'datetime', 'found_at' => 'datetime', 'chance_snapshot' => 'float',
    ];

    public function config(): BelongsTo
    {
        return $this->belongsTo(TreasureMapConfig::class, 'treasure_map_config_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function targetMap(): BelongsTo
    {
        return $this->belongsTo(Map::class, 'target_map_id');
    }

    public function scopeActiveInBackpack(Builder $query, int $userId): Builder
    {
        return $query->where('treasure_hunts.user_id', $userId)
            ->whereNotNull('activated_at')
            ->whereNull('found_at')
            ->whereIn('map_item_id', Backpack::query()->select('item_id')->where('user_id', $userId)->where('equipped', 0));
    }

    public static function isSearching(int $userId): bool
    {
        return app(SchemaTables::class)->has('treasure_hunts') && self::query()->where('user_id', $userId)
            ->whereNull('found_at')->whereNotNull('map_item_id')->where('expires_at', '>', now())->exists();
    }

    public static function cancelSearchForUser(int $userId): void
    {
        if (app(SchemaTables::class)->has('treasure_hunts')) {
            self::query()->where('user_id', $userId)->whereNull('found_at')
                ->update(['search_token' => null, 'started_at' => null, 'completes_at' => null, 'expires_at' => null, 'chance_snapshot' => null]);
        }
    }
}
