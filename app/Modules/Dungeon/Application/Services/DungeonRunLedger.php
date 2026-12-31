<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Dungeon\Domain\Contracts\TransactionManager;
use App\Modules\Dungeon\Domain\Enums\DungeonRunStatus;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRunParticipant;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;

/** Учёт забега: участники, их итог, провал и общее завершение забега с наградами. */
final class DungeonRunLedger
{
    public function __construct(
        private readonly DungeonRewardService $rewardService,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function createRun(Dungeon $dungeon, int $leaderUserId): DungeonRun
    {
        return DungeonRun::query()->create([
            'dungeon_id' => $dungeon->id,
            'leader_user_id' => $leaderUserId,
            'status' => DungeonRunStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => $dungeon->hasDungeonTimer() ? now()->addSeconds($dungeon->time_limit_seconds) : null,
        ]);
    }

    public function addParticipant(DungeonRun $run, DungeonSession $session): void
    {
        DungeonRunParticipant::query()->create([
            'dungeon_run_id' => $run->id,
            'user_id' => $session->user_id,
            'dungeon_session_id' => $session->id,
            'status' => 'active',
        ]);
    }

    public function markParticipantFinished(DungeonSession $session, string $status): void
    {
        if ($session->dungeon_run_id === null) {
            return;
        }

        DungeonRunParticipant::query()
            ->where('dungeon_run_id', $session->dungeon_run_id)
            ->where('user_id', $session->user_id)
            ->update(['status' => $status, 'finished_at' => now()]);

        $hasActive = DungeonRunParticipant::query()
            ->where('dungeon_run_id', $session->dungeon_run_id)
            ->where('status', 'active')
            ->exists();
        if (! $hasActive) {
            DungeonRun::query()->whereKey($session->dungeon_run_id)->update([
                'status' => DungeonRunStatus::ABANDONED->value,
                'finished_at' => now(),
            ]);
        }
    }

    public function markRunFailed(DungeonSession $session, string $reason): void
    {
        if ($session->dungeon_run_id === null) {
            return;
        }

        $failed = DungeonRun::query()->whereKey($session->dungeon_run_id)->where('status', DungeonRunStatus::ACTIVE)->update([
            'status' => DungeonRunStatus::FAILED->value,
            'failure_reason' => $reason,
            'finished_at' => now(),
        ]);
        if ($failed === 0) {
            return;
        }
        DungeonRunParticipant::query()->where('dungeon_run_id', $session->dungeon_run_id)->update([
            'status' => 'failed',
            'finished_at' => now(),
        ]);
    }

    public function completeSharedRun(DungeonSession $session): void
    {
        $this->transactionManager->run(function () use ($session): void {
            $completed = DungeonRun::query()
                ->whereKey($session->dungeon_run_id)
                ->where('status', DungeonRunStatus::ACTIVE->value)
                ->update([
                    'status' => DungeonRunStatus::COMPLETED->value,
                    'finished_at' => now(),
                    'stage_expires_at' => null,
                ]);

            if ($completed === 0) {
                return;
            }

            $run = DungeonRun::query()->with(['dungeon', 'participants.user'])->findOrFail($session->dungeon_run_id);
            $run->participants()->update(['status' => 'completed', 'finished_at' => now()]);
            $run->sessions()->update(['completed_at' => now()]);
            foreach ($run->participants as $participant) {
                if ($participant->user !== null) {
                    $this->rewardService->grant($run->dungeon, $participant->user);
                }
            }
        });
    }
}
