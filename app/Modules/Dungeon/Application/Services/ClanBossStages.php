<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Domain\Events\BattleUpdated;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Dungeon\Domain\Events\ClanBossRunExpired;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRunStage;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonStage;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Жизненный цикл забега на клан-босса: появление этапов, переход к следующему боссу и истечение забега. */
final class ClanBossStages
{
    public function __construct(private readonly ClanBossRewardService $rewardService) {}

    public function expireOverdue(CarbonInterface $now): int
    {
        $processed = 0;

        ClanBossRun::query()
            ->where('status', ClanBossRun::STATUS_ACTIVE)
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->each(function (ClanBossRun $run) use (&$processed): void {
                DB::transaction(function () use ($run): void {
                    $this->expireRun($run);
                }, attempts: 3);
                $processed++;
            });

        return $processed;
    }

    public function expireRun(ClanBossRun $run): void
    {
        $locked = ClanBossRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();
        if (! $locked->isActive()) {
            return;
        }

        $current = ClanBossRunStage::query()
            ->where('clan_boss_run_id', $locked->id)
            ->where('status', ClanBossRunStage::STATUS_ACTIVE)
            ->lockForUpdate()
            ->get();

        foreach ($current as $stageState) {
            $stageState->update(['status' => ClanBossRunStage::STATUS_EXPIRED]);
            $this->deactivateInstance($stageState);
            $this->rewardService->grantGoldForUnfinishedStage($locked, $stageState);
        }

        $locked->update([
            'status' => ClanBossRun::STATUS_EXPIRED,
            'finished_at' => now(),
        ]);
        $locked->loadMissing('dungeon');
        ClanBossRunExpired::dispatch(
            clanId: (int) $locked->clan_id,
            dungeonNameTranslations: $locked->dungeon->getTranslations('name'),
        );
    }

    public function advanceToNextStage(ClanBossRun $run, ClanBossRunStage $doneState, AttackResultDTO $log): void
    {
        $run = ClanBossRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();
        if (! $run->isActive()) {
            return;
        }

        if ($run->isExpired()) {
            $this->expireRun($run);

            return;
        }

        $doneStage = $doneState->stage;
        $next = $doneStage->next_stage_id !== null
            ? DungeonStage::query()->find($doneStage->next_stage_id)
            : DungeonStage::query()
                ->where('dungeon_id', $run->dungeon_id)
                ->where('number', '>', $doneStage->number)
                ->orderBy('number')
                ->first();

        if ($next === null || (int) $next->dungeon_id !== (int) $run->dungeon_id) {
            $run->update([
                'status' => ClanBossRun::STATUS_COMPLETED,
                'finished_at' => now(),
            ]);
            $log->log('<p><b>Поход завершён: все боссы повержены!</b></p>');

            return;
        }

        $this->spawnStage($run, $next);
        $run->update(['current_stage_id' => $next->id]);
        $log->log(sprintf(
            '<p><b>Следующий босс пробудился: %s!</b></p>',
            e((string) $next->name),
        ));
    }

    public function spawnStage(ClanBossRun $run, DungeonStage $stage): ClanBossRunStage
    {
        $definition = $stage->monsters()->with('monster')->first();
        if ($definition === null || $definition->monster === null) {
            throw new RuntimeException(sprintf('У этапа %d нет босса.', $stage->number));
        }

        $structure = Structure::query()
            ->where('dungeon_id', $run->dungeon_id)
            ->where('type', Structure::TYPE_CLAN_BOSS)
            ->orderBy('id')
            ->first();

        if ($structure === null || $structure->location_id === null) {
            throw new RuntimeException('Нет структуры логова для этого данжа.');
        }

        $monster = $definition->monster;

        $stageState = ClanBossRunStage::query()->create([
            'clan_boss_run_id' => $run->id,
            'dungeon_stage_id' => $stage->id,
            'hp_max' => $monster->hp,
            'status' => ClanBossRunStage::STATUS_ACTIVE,
            'started_at' => now(),
            // Клановые боссы живут до убийства или завершения всего похода.
            'expires_at' => null,
        ]);

        $instance = MonsterOnLocation::query()->create([
            'location_id' => $structure->location_id,
            'monster_id' => $monster->id,
            'hp_now' => $monster->hp,
            'hp_max' => $monster->hp,
            'active' => 1,
            'aggression' => 0,
            'is_drop_money' => 1,
            'current_phase' => 1,
            'clan_boss_stage_state_id' => $stageState->id,
        ]);

        $stageState->update(['monster_on_location_id' => $instance->id]);

        return $stageState->fresh();
    }

    public function deactivateInstance(ClanBossRunStage $stageState): void
    {
        if ($stageState->monster_on_location_id === null) {
            return;
        }

        MonsterOnLocation::query()
            ->whereKey($stageState->monster_on_location_id)
            ->update(['active' => 0]);

        $battles = Battle::query()->where('status', BattleStatus::ACTIVE)
            ->whereHas('details', fn ($query) => $query->where('location_monster_id', $stageState->monster_on_location_id));

        foreach ((clone $battles)->orderBy('id')->lockForUpdate()->pluck('id') as $battleId) {
            Battle::query()->whereKey($battleId)->update(['status' => BattleStatus::FINISH]);
            DB::afterCommit(static function () use ($battleId): void {
                try {
                    BattleUpdated::dispatch((int) $battleId, null);
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
        }
    }
}
