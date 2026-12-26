<?php

declare(strict_types=1);

namespace App\Modules\Monster\Infrastructure\Persistence;

use App\Modules\Monster\Domain\Contracts\MonsterActiveEffectReader;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use Illuminate\Support\Collection;

final class EloquentMonsterActiveEffectReader implements MonsterActiveEffectReader
{
    public function combatEffectsForSpawn(int $locationMonsterId): Collection
    {
        return MonsterActiveEffect::query()
            ->where('location_monster_id', $locationMonsterId)
            ->whereNull('battle_id')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('effect')
            ->get();
    }
}
