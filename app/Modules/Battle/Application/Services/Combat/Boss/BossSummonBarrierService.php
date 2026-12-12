<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Boss;

use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;

/**
 * Барьер босса: пока жив хоть один миньон, призванный механикой с config.grants_barrier,
 * босс неуязвим. Список призванных хранит SummonMinionsMechanic в boss_metadata.mechanic_data
 * (mechanic_{id}_summoned_ids), флаг барьера — mechanic_{id}_barrier.
 */
final class BossSummonBarrierService
{
    public function isActive(Battle $battle): bool
    {
        return $this->aliveBarrierMinions($battle) > 0;
    }

    public function aliveBarrierMinions(Battle $battle): int
    {
        $data = ($battle->boss_metadata ?? [])['mechanic_data'] ?? [];

        $ids = [];
        foreach ($data as $key => $value) {
            if (! preg_match('/^mechanic_(\d+)_barrier$/', (string) $key, $matches) || $value !== true) {
                continue;
            }
            $summoned = $data["mechanic_{$matches[1]}_summoned_ids"] ?? [];
            if (is_array($summoned)) {
                array_push($ids, ...array_map('intval', $summoned));
            }
        }

        if ($ids === []) {
            return 0;
        }

        return BattleDetail::query()
            ->where('battle_id', $battle->id)
            ->whereIn('location_monster_id', $ids)
            ->where('status', BattleDetailStatus::LIFE)
            ->count();
    }
}
