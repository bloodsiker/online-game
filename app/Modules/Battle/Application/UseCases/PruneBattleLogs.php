<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Domain\Enums\BattleStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Удаляет завершённые бои старше срока хранения целиком: раунды, удары, участников и урон (battle_details,
 * battle_rounds, battle_round_hits, battle_monster_damage) и сам бой. Бои с боссами не трогаются: на них ссылаются
 * главная страница, лог побед и награды за знания босса. Активные бои не удаляются независимо от возраста.
 * Работает пачками, пока не вышел бюджет времени, — большой хвост старых боёв разбирается за несколько запусков.
 */
final class PruneBattleLogs
{
    private const BATCH = 200;

    /** @return array{battles: int, rounds: int} */
    public function execute(CarbonInterface $now, int $retentionDays, int $budgetSeconds = 60): array
    {
        $cutoff = $now->copy()->subDays(max(1, $retentionDays));
        $deadline = microtime(true) + max(1, $budgetSeconds);
        $battles = 0;
        $rounds = 0;

        do {
            $ids = $this->expiredBattleIds($cutoff);
            if ($ids === []) {
                break;
            }

            // Дочерние строки удаляем явно (в MySQL это сделал бы и каскад): не зависим от драйвера и внешних ключей.
            DB::table('battle_round_hits')->whereIn('battle_round_id', DB::table('battle_rounds')->whereIn('battle_id', $ids)->select('id'))->delete();
            $rounds += DB::table('battle_rounds')->whereIn('battle_id', $ids)->delete();
            DB::table('battle_details')->whereIn('battle_id', $ids)->delete();
            DB::table('battle_monster_damage')->whereIn('battle_id', $ids)->delete();
            $battles += DB::table('battles')->whereIn('id', $ids)->delete();
        } while (microtime(true) < $deadline);

        return ['battles' => $battles, 'rounds' => $rounds];
    }

    /** @return list<int> */
    private function expiredBattleIds(CarbonInterface $cutoff): array
    {
        return DB::table('battles')
            ->where('status', BattleStatus::FINISH->value)
            ->where('updated_at', '<', $cutoff)
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('boss_defeat_logs')
                ->whereColumn('boss_defeat_logs.battle_id', 'battles.id'))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('boss_knowledge_reward_claims')
                ->whereColumn('boss_knowledge_reward_claims.battle_id', 'battles.id'))
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('battle_details as bd')
                ->join('monster_on_locations as mol', 'mol.id', '=', 'bd.location_monster_id')
                ->join('monsters as m', 'm.id', '=', 'mol.monster_id')
                ->whereColumn('bd.battle_id', 'battles.id')
                ->where('m.is_boss', true))
            ->orderBy('id')
            ->limit(self::BATCH)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
