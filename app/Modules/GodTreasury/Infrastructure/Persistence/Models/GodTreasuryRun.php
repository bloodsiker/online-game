<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class GodTreasuryRun extends Model
{
    protected $table = 'god_treasury_runs';

    protected $guarded = [];

    protected $casts = [
        'phase' => TreasuryPhase::class,
        'phase_ends_at' => 'datetime',
    ];

    public function tier(): BelongsTo
    {
        return $this->belongsTo(GodTreasuryTier::class, 'tier_id');
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(GodTreasuryMap::class, 'map_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(DungeonSession::class, 'dungeon_session_id');
    }

    public function mechanisms(): HasMany
    {
        return $this->hasMany(GodTreasuryRunMechanism::class, 'run_id')->orderBy('id');
    }

    public function chests(): HasMany
    {
        return $this->hasMany(GodTreasuryChest::class, 'run_id')->orderBy('id');
    }

    public function isPhaseActive(TreasuryPhase $phase): bool
    {
        return $this->phase === $phase && $this->phase_ends_at !== null && now()->lt($this->phase_ends_at);
    }
}
