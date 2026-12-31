<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Domain\Enums\BattleStatus;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Удаляет завершённые бои старше срока хранения целиком: раунды, удары, участников и урон (battle_details,
 * battle_rounds, battle_round_hits, battle_monster_damage) и сам бой. Активные бои не удаляются независимо от возраста.
 *
 * Бои с боссами целиком не удаляются никогда: на них каскадом завязаны лог побед (рейтинг убийств боссов) и награды
 * за знания босса. Вместо этого через свой, более долгий срок у них стирается только текст боя — раунды и удары,
 * основной объём таблиц. Сам бой, участники, урон и запись о победе остаются.
 *
 * Работает пачками, пока не вышел бюджет времени, — большой хвост старых боёв разбирается за несколько запусков.
 */
final class PruneBattleLogs
{
    private const BATCH = 200;

    /** @return array{battles: int, rounds: int, bossRounds: int} */
    public function execute(CarbonInterface $now, int $retentionDays, int $budgetSeconds = 60, ?int $bossRetentionDays = null): array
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

        $bossRounds = 0;
        if ($bossRetentionDays !== null) {
            $bossCutoff = $now->copy()->subDays(max($retentionDays, $bossRetentionDays));
            while (microtime(true) < $deadline) {
                $ids = $this->expiredBossBattleIds($bossCutoff);
                if ($ids === []) {
                    break;
                }

                DB::table('battle_round_hits')->whereIn('battle_round_id', DB::table('battle_rounds')->whereIn('battle_id', $ids)->select('id'))->delete();
                $bossRounds += DB::table('battle_rounds')->whereIn('battle_id', $ids)->delete();
            }
        }

        return ['battles' => $battles, 'rounds' => $rounds, 'bossRounds' => $bossRounds];
    }

    /** Завершённые бои с боссами старше срока, у которых ещё остался текст боя. @return list<int> */
    private function expiredBossBattleIds(CarbonInterface $cutoff): array
    {
        return DB::table('battles')
            ->where('status', BattleStatus::FINISH->value)
            ->where('updated_at', '<', $cutoff)
            ->whereExists(fn (Builder $query) => $query->selectRaw('1')->from('battle_rounds')
                ->whereColumn('battle_rounds.battle_id', 'battles.id'))
            ->where(fn (Builder $query) => $this->whereBossBattle($query))
            ->orderBy('id')
            ->limit(self::BATCH)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /** @return list<int> */
    private function expiredBattleIds(CarbonInterface $cutoff): array
    {
        return DB::table('battles')
            ->where('status', BattleStatus::FINISH->value)
            ->where('updated_at', '<', $cutoff)
            ->where(fn (Builder $query) => $this->whereNotBossBattle($query))
            ->orderBy('id')
            ->limit(self::BATCH)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Признаки боя с боссом: он есть в логе побед, по нему выдавались награды за знания или в нём участвовал монстр-босс.
     *
     * @return list<Closure(Builder): Builder>
     */
    private function bossBattleMarkers(): array
    {
        return [
            fn (Builder $sub) => $sub->selectRaw('1')->from('boss_defeat_logs')
                ->whereColumn('boss_defeat_logs.battle_id', 'battles.id'),
            fn (Builder $sub) => $sub->selectRaw('1')->from('boss_knowledge_reward_claims')
                ->whereColumn('boss_knowledge_reward_claims.battle_id', 'battles.id'),
            fn (Builder $sub) => $sub->selectRaw('1')->from('battle_details as bd')
                ->join('monster_on_locations as mol', 'mol.id', '=', 'bd.location_monster_id')
                ->join('monsters as m', 'm.id', '=', 'mol.monster_id')
                ->whereColumn('bd.battle_id', 'battles.id')
                ->where('m.is_boss', true),
        ];
    }

    private function whereBossBattle(Builder $query): void
    {
        foreach ($this->bossBattleMarkers() as $marker) {
            $query->orWhereExists($marker);
        }
    }

    private function whereNotBossBattle(Builder $query): void
    {
        foreach ($this->bossBattleMarkers() as $marker) {
            $query->whereNotExists($marker);
        }
    }
}
