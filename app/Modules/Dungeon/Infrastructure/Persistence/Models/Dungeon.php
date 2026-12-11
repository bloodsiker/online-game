<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Infrastructure\Persistence\Models;

use App\Modules\Dungeon\Domain\Enums\DungeonCooldownType;
use App\Modules\Dungeon\Domain\Enums\DungeonDeathBehavior;
use App\Modules\Dungeon\Domain\Enums\DungeonType;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dungeon extends Model
{
    use HasLegacyTranslations;

    public $translatable = ['name', 'description'];

    protected $fillable = [
        'name', 'description', 'tier', 'type',
        'entry_share_item_id', 'max_players',
        'cooldown_type', 'cooldown_seconds',
        'time_limit_seconds', 'min_level', 'is_active',
        'is_clan_boss',
        'clan_boss_hit_batch_size', 'clan_boss_hit_batch_cooldown_seconds',
        'map_id', 'entry_location_id', 'first_location_id',
        'exit_location_id', 'return_location_id',
        'death_behavior', 'death_return_location_id',
        'monster_respawn',
        'wave_count',
        'xp_multiplier',
        'is_endless', 'power_per_wave', 'chance_per_wave',
        'wave_monsters_base', 'wave_monsters_step', 'wave_monsters_max', 'wave_monsters_per_extra_player',
        'checkpoint_every', 'boss_every', 'wave_gold_base', 'weekly_reward_min_wave',
    ];

    protected $casts = [
        'type' => DungeonType::class,
        'cooldown_type' => DungeonCooldownType::class,
        'death_behavior' => DungeonDeathBehavior::class,
        'is_active' => 'boolean',
        'is_clan_boss' => 'boolean',
        'monster_respawn' => 'boolean',
        'is_endless' => 'boolean',
        'power_per_wave' => 'float',
        'chance_per_wave' => 'float',
    ];

    public function entryItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'entry_share_item_id');
    }

    public function isEntryReady(): bool
    {
        // Временно закрыто на время подготовки контента.
        return ! in_array($this->getTranslation('name', 'ru'), ['Тёмное Подземелье', 'Темное Подземелье'], true);
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function entryLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'entry_location_id');
    }

    public function firstLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'first_location_id');
    }

    public function exitLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'exit_location_id');
    }

    public function returnLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'return_location_id');
    }

    public function deathReturnLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'death_return_location_id');
    }

    public function gates(): HasMany
    {
        return $this->hasMany(DungeonGate::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(DungeonSession::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class, 'dungeon_id');
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(DungeonReward::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(DungeonStage::class)->orderBy('number');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(DungeonRun::class);
    }

    public function wavePools(): HasMany
    {
        return $this->hasMany(DungeonWavePool::class);
    }

    public function checkpointRewards(): HasMany
    {
        return $this->hasMany(DungeonCheckpointReward::class);
    }

    public function weeklyRewards(): HasMany
    {
        return $this->hasMany(DungeonWeeklyReward::class)->orderBy('place');
    }

    public function records(): HasMany
    {
        return $this->hasMany(DungeonRecord::class);
    }

    /** Бесконечный survival: волны по всей арене данжа, сила растёт с номером волны, без финала. */
    public function isEndless(): bool
    {
        return $this->isSurvival() && (bool) $this->is_endless;
    }

    public function requiresKey(): bool
    {
        return $this->entry_share_item_id !== null;
    }

    public function isGroup(): bool
    {
        return $this->max_players > 1;
    }

    public function hasGlobalCooldown(): bool
    {
        return $this->cooldown_type === DungeonCooldownType::GLOBAL;
    }

    public function hasDungeonTimer(): bool
    {
        return $this->time_limit_seconds !== null;
    }

    public function isSurvival(): bool
    {
        return $this->type === DungeonType::SURVIVAL;
    }

    public function isTower(): bool
    {
        return $this->type === DungeonType::TOWER;
    }

    public function isClanBoss(): bool
    {
        return (bool) $this->is_clan_boss;
    }

    public function clanBossRuns(): HasMany
    {
        return $this->hasMany(ClanBossRun::class);
    }
}
