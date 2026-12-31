<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossContribution;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossPlayerAttackState;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRunStage;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use RuntimeException;

/** Лимит ударов игрока по клан-боссу: пачки атак, откат между ними и учёт сделанных ударов. Вызывается внутри транзакции боя. */
final class ClanBossHitLimits
{
    /**
     * Проверки перед ударом. Возвращает залоченное состояние этапа.
     *
     * @throws RuntimeException
     */
    public function assertCanHit(User $user, MonsterOnLocation $boss): ClanBossRunStage
    {
        $stageState = ClanBossRunStage::query()
            ->whereKey($boss->clan_boss_stage_state_id)
            ->lockForUpdate()
            ->first();

        if ($stageState === null || ! $stageState->isActive()) {
            throw new RuntimeException('Этот босс уже повержен.');
        }

        $run = ClanBossRun::query()->whereKey($stageState->clan_boss_run_id)->lockForUpdate()->firstOrFail();
        if (! $run->isActive() || $run->isExpired()) {
            throw new RuntimeException('Поход завершён.');
        }

        $membership = $user->clanMembership;
        if ($membership === null || (int) $membership->clan_id !== (int) $run->clan_id) {
            throw new RuntimeException('Бить босса может только свой клан.');
        }

        if (! $membership->clan->hasPaidTax()) {
            throw new RuntimeException(__('clan.boss_tax_required'));
        }

        $attackState = $this->lockPlayerAttackState($run, $user);
        if ($attackState->cooldown_until !== null && now()->lt($attackState->cooldown_until)) {
            throw new RuntimeException(sprintf(
                'Пакет ударов восстановится через %s.',
                $this->formatCompactDuration((int) now()->diffInSeconds($attackState->cooldown_until)),
            ));
        }

        $batchSize = max(1, (int) $run->dungeon->clan_boss_hit_batch_size);
        if ($attackState->hits_in_batch >= $batchSize && $attackState->cooldown_until === null) {
            // Recovery may have elapsed between scheduler ticks; the next hit
            // starts a fresh batch, without requiring a background reset job.
            $attackState->forceFill(['hits_in_batch' => 0])->save();
        }

        return $stageState;
    }

    public function recordHit(User $user, ClanBossRunStage $stageState, int $damage): void
    {
        $run = ClanBossRun::query()->with('dungeon')->whereKey($stageState->clan_boss_run_id)->firstOrFail();
        $attackState = $this->lockPlayerAttackState($run, $user);
        $batchSize = max(1, (int) $run->dungeon->clan_boss_hit_batch_size);
        $cooldownSeconds = max(0, (int) $run->dungeon->clan_boss_hit_batch_cooldown_seconds);

        if ($attackState->cooldown_until !== null && now()->greaterThanOrEqualTo($attackState->cooldown_until)) {
            $attackState->hits_in_batch = 0;
            $attackState->cooldown_until = null;
        }

        $attackState->hits_in_batch++;
        if ($attackState->hits_in_batch >= $batchSize) {
            $attackState->cooldown_until = $cooldownSeconds > 0 ? now()->addSeconds($cooldownSeconds) : null;
            if ($cooldownSeconds === 0) {
                $attackState->hits_in_batch = 0;
            }
        }
        $attackState->save();

        try {
            $contribution = ClanBossContribution::query()->firstOrCreate(
                [
                    'clan_boss_run_id' => $stageState->clan_boss_run_id,
                    'dungeon_stage_id' => $stageState->dungeon_stage_id,
                    'user_id' => $user->id,
                ],
                ['damage' => 0, 'hits' => 0],
            );
        } catch (QueryException) {
            // Параллельный первый удар: строка уже создана соседней транзакцией.
            $contribution = ClanBossContribution::query()
                ->where('clan_boss_run_id', $stageState->clan_boss_run_id)
                ->where('dungeon_stage_id', $stageState->dungeon_stage_id)
                ->where('user_id', $user->id)
                ->firstOrFail();
        }

        if ($damage > 0) {
            $contribution->increment('damage', $damage);
        }
        $contribution->increment('hits');
        $contribution->update(['last_hit_at' => now()]);
    }

    /** @return array{hits_left: int, batch_size: int, cooldown_until: ?CarbonInterface} */
    public function playerAttackBatchStatus(ClanBossRun $run, User $user): array
    {
        $run->loadMissing('dungeon');
        $batchSize = max(1, (int) $run->dungeon->clan_boss_hit_batch_size);
        $state = ClanBossPlayerAttackState::query()
            ->where('clan_boss_run_id', $run->id)
            ->where('user_id', $user->id)
            ->first();
        $cooldownUntil = $state?->cooldown_until;

        if ($cooldownUntil !== null && now()->lt($cooldownUntil)) {
            return ['hits_left' => 0, 'batch_size' => $batchSize, 'cooldown_until' => $cooldownUntil];
        }

        $hitsLeft = $state === null || ($cooldownUntil !== null && now()->greaterThanOrEqualTo($cooldownUntil))
            ? $batchSize
            : max(0, $batchSize - (int) $state->hits_in_batch);

        return ['hits_left' => $hitsLeft, 'batch_size' => $batchSize, 'cooldown_until' => null];
    }

    /**
     * Сколько ударов по этому боссу осталось в текущем пакете у игрока.
     * Возвращает null, если инстанс не относится к клановому боссу.
     */
    public function hitsLeftFor(MonsterOnLocation $boss, User $user): ?int
    {
        if (! $boss->isClanBoss()) {
            return null;
        }

        $boss->loadMissing('clanBossStageState.run.dungeon');
        $run = $boss->clanBossStageState?->run;
        if ($run === null) {
            return null;
        }

        return $this->playerAttackBatchStatus($run, $user)['hits_left'];
    }

    /**
     * Удобный вариант hitsLeftFor() для вызова из любого места, где под рукой
     * есть BattleDetail (например, атакуемый моб боя), а не сам инстанс босса.
     */
    public function hitsLeftForBattleDetail(?BattleDetail $randomAttackedMonster, User $user): ?int
    {
        $boss = $randomAttackedMonster?->locationMonster;
        if ($boss === null) {
            return null;
        }

        return $this->hitsLeftFor($boss, $user);
    }

    public function lockPlayerAttackState(ClanBossRun $run, User $user): ClanBossPlayerAttackState
    {
        ClanBossPlayerAttackState::query()->firstOrCreate(
            ['clan_boss_run_id' => $run->id, 'user_id' => $user->id],
            ['hits_in_batch' => 0],
        );

        return ClanBossPlayerAttackState::query()
            ->where('clan_boss_run_id', $run->id)
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function formatCompactDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        if ($seconds < 60) {
            return $seconds.'с';
        }

        // For longer waits, round up to a full minute so the displayed time
        // never understates the remaining cooldown.
        $seconds = intdiv($seconds + 59, 60) * 60;
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $parts = [];
        if ($days > 0) {
            $parts[] = $days.'д';
        }
        if ($hours > 0) {
            $parts[] = $hours.'ч';
        }
        if ($minutes > 0) {
            $parts[] = $minutes.'м';
        }

        return $parts !== [] ? implode(' ', $parts) : '0м';
    }
}
