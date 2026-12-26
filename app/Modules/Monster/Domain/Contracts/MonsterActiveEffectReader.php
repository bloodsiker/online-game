<?php

declare(strict_types=1);

namespace App\Modules\Monster\Domain\Contracts;

use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use Illuminate\Support\Collection;

interface MonsterActiveEffectReader
{
    /**
     * Действующие боевые магические эффекты спавна (с эффектом): живут до expires_at
     * и не привязаны к бою, поэтому переживают его завершение.
     *
     * @return Collection<int, MonsterActiveEffect>
     */
    public function combatEffectsForSpawn(int $locationMonsterId): Collection;
}
