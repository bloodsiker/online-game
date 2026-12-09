<?php

declare(strict_types=1);

namespace App\Modules\Monster\Application\UseCases;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Удаляет мёртвые спавны монстров (monster_on_locations.active = 0): убитый моб остаётся строкой навсегда,
 * хотя респавн создаёт новую и неактивные строки никто не переиспользует.
 *
 * Не трогает спавны, на которые ещё ссылаются данные: участники и раунды сохранённых боёв (лог боя показывает
 * имя монстра через спавн), награды за знания босса, клановые боссы. Запускается после очистки старых боёв,
 * поэтому за срок хранения боёв спавны обычных мобов освобождаются сами.
 */
final class PruneDeadMonsterSpawns
{
    private const BATCH = 1000;

    public function execute(CarbonInterface $now, int $retentionDays, int $budgetSeconds = 60): int
    {
        $cutoff = $now->copy()->subDays(max(1, $retentionDays));
        $deadline = microtime(true) + max(1, $budgetSeconds);
        $deleted = 0;

        do {
            $ids = $this->deadSpawnIds($cutoff);
            if ($ids === []) {
                break;
            }

            // Зависимые строки удаляем явно (в MySQL это сделал бы и каскад): не зависим от драйвера и внешних ключей.
            DB::table('monster_active_effects')->whereIn('location_monster_id', $ids)->delete();
            DB::table('battle_monster_damage')->whereIn('location_monster_id', $ids)->delete();
            $deleted += DB::table('monster_on_locations')->whereIn('id', $ids)->delete();
        } while (microtime(true) < $deadline);

        return $deleted;
    }

    /** @return list<int> */
    private function deadSpawnIds(CarbonInterface $cutoff): array
    {
        return DB::table('monster_on_locations as mol')
            ->where('mol.active', 0)
            ->whereNull('mol.clan_boss_stage_state_id')
            ->where(fn (Builder $query) => $query->where('mol.updated_at', '<', $cutoff)
                ->orWhere(fn (Builder $nullDate) => $nullDate->whereNull('mol.updated_at')->where('mol.created_at', '<', $cutoff)))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('battle_details as bd')
                ->whereColumn('bd.location_monster_id', 'mol.id'))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('battle_rounds as br')
                ->whereColumn('br.location_monster_id', 'mol.id'))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('boss_knowledge_reward_claims as c')
                ->whereColumn('c.monster_on_location_id', 'mol.id'))
            ->orderBy('mol.id')
            ->limit(self::BATCH)
            ->pluck('mol.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
