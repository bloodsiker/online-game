<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Dungeon\Domain\Contracts\DungeonSessionRepository;
use App\Modules\Dungeon\Domain\Contracts\TransactionManager;
use App\Modules\Dungeon\Domain\Enums\DungeonDeathBehavior;
use App\Modules\Dungeon\Domain\Enums\DungeonRunStatus;
use App\Modules\Dungeon\Domain\Events\DungeonSessionClosed;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRunParticipant;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Party\Infrastructure\Persistence\Models\Party;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DungeonCoordinator
{
    public function __construct(
        private readonly DungeonSessionRepository $sessionRepository,
        private readonly DungeonStageService $stageService,
        private readonly DungeonRewardService $rewardService,
        private readonly TransactionManager $transactionManager,
        private readonly EndlessWaveService $endlessWaveService,
        private readonly DungeonEntryGuard $entryGuard,
        private readonly DungeonRunLedger $runs,
        private readonly DungeonSpawner $spawner,
    ) {}

    public function enterSolo(Dungeon $dungeon, User $user): DungeonSession
    {
        $this->entryGuard->validateEntry($dungeon, $user);

        return $this->transactionManager->run(function () use ($dungeon, $user) {
            $this->entryGuard->consumeEntryKey($dungeon, $user);
            $this->entryGuard->applyPersonalCooldown($dungeon, $user->id);
            $this->entryGuard->applyGlobalCooldown($dungeon);
            $run = $this->runs->createRun($dungeon, $user->id);
            $session = $this->createSession($dungeon, $user->id, runId: $run->id);
            $this->runs->addParticipant($run, $session);

            if ($dungeon->isTower()) {
                $this->stageService->start($run, $session, collect([$user]));
            } else {
                $this->teleportUser($user, $dungeon->first_location_id);
                $this->spawner->spawnMonstersForSession($dungeon, $session->id);
            }

            return $session;
        });
    }

    public function resumeExistingSessionIfAllowed(Dungeon $dungeon, User $user): ?DungeonSession
    {
        $session = $this->sessionRepository->findByUserId($user->id);

        if ($session === null) {
            return null;
        }

        if ($session->isExpired()) {
            $this->expireSessionIfNeeded($user);

            return null;
        }

        if ($session->dungeon_id !== $dungeon->id) {
            throw new RuntimeException('Вы уже находитесь в другом данже.');
        }

        $user->loadMissing('currentLocation');
        $isOutsideDungeon = (int) $user->currentLocation?->dungeon_id !== (int) $session->dungeon_id;

        if ($dungeon->death_behavior !== DungeonDeathBehavior::KICK_CAN_REENTER && ! $isOutsideDungeon) {
            throw new RuntimeException('Вы уже находитесь в данже.');
        }

        $returnLocationId = $dungeon->first_location_id;
        if ($returnLocationId === null) {
            throw new RuntimeException('Данж ещё не настроен (нет первой локации).');
        }

        $this->transactionManager->run(function () use ($user, $returnLocationId) {
            $this->teleportUser($user, $returnLocationId);
        });

        return $session;
    }

    public function enterWithParty(Dungeon $dungeon, User $leader, Party $party): DungeonSession
    {
        if (! $party->isLeader($leader->id)) {
            throw new RuntimeException('Только лидер группы может войти в данж.');
        }

        $participants = $party->members->pluck('user');

        foreach ($participants as $user) {
            $this->entryGuard->validateEntry($dungeon, $user);
        }

        return $this->transactionManager->run(function () use ($dungeon, $leader, $participants) {
            foreach ($participants as $user) {
                $this->entryGuard->consumeEntryKey($dungeon, $user);
            }
            $this->entryGuard->applyGlobalCooldown($dungeon);
            $run = $this->runs->createRun($dungeon, $leader->id);
            $this->entryGuard->applyPersonalCooldown($dungeon, $leader->id);
            $leaderSession = $this->createSession($dungeon, $leader->id, runId: $run->id);
            $this->runs->addParticipant($run, $leaderSession);

            foreach ($participants as $user) {
                if ($user->id === $leader->id) {
                    continue;
                }

                $this->entryGuard->applyPersonalCooldown($dungeon, $user->id);
                $session = $this->createSession($dungeon, $user->id, $leaderSession->id, $run->id);
                $this->runs->addParticipant($run, $session);
            }

            if ($dungeon->isTower()) {
                $this->stageService->start($run, $leaderSession, $participants);
            } else {
                foreach ($participants as $user) {
                    $this->teleportUser($user, $dungeon->first_location_id);
                }
                $this->spawner->spawnMonstersForSession($dungeon, $leaderSession->id, $participants->count());
            }

            return $leaderSession;
        });
    }

    public function exitDungeon(User $user): void
    {
        $session = $this->sessionRepository->findByUserId($user->id);

        if ($session === null) {
            return;
        }

        $returnLocationId = $this->returnLocationId($session);

        $this->transactionManager->run(function () use ($user, $session, $returnLocationId) {
            if ($session->dungeon?->isEndless()) {
                $locked = DungeonSession::with('dungeon')->whereKey($session->id)->lockForUpdate()->first();
                if ($locked !== null) {
                    $root = DungeonSession::with('dungeon')->whereKey($locked->monsterSessionId())->lockForUpdate()->first();
                    if ($root !== null) {
                        $this->endlessWaveService->settleIfCleared($root);
                    }
                    $this->endlessWaveService->payOutOnExit($locked->refresh(), $user);
                }
            }
            $this->teleportUser($user, $returnLocationId);
            $this->runs->markParticipantFinished($session, 'abandoned');
            $this->spawner->cleanupSessionMonsters($session);
            $this->sessionRepository->delete($session);
            $this->dispatchClosed($session);
        });
    }

    public function expireSessionIfNeeded(User $user): bool
    {
        $observed = $this->sessionRepository->findByUserId($user->id);
        if ($observed === null) {
            return false;
        }
        // Дешёвая проверка без блокировок: срок не вышел ни у похода, ни у этапа — тяжёлый путь не нужен.
        // Под блокировкой срок перепроверяется ниже, поэтому гонка двух запросов безопасна.
        $run = $observed->run;
        $stageMayExpire = $run?->status === DungeonRunStatus::ACTIVE
            && $run->stage_expires_at !== null && now()->gt($run->stage_expires_at);
        if (! $observed->isExpired() && ! $stageMayExpire) {
            return false;
        }
        $ids = $this->sessionUserIds($observed);

        return $this->transactionManager->run(function () use ($user, $observed, $ids): bool {
            $this->lockSessionUsers($ids);
            $battleQuery = Battle::whereIn('id',
                BattleDetail::whereIn('user_id', $ids)->select('battle_id'));
            if ($observed->dungeon_run_id !== null) {
                $battleQuery->where('dungeon_run_id', $observed->dungeon_run_id);
            } else {
                $battleQuery->whereHas('details', fn ($detail) => $detail->whereHas('locationMonster',
                    fn ($spawn) => $spawn->where('dungeon_session_id', $observed->monsterSessionId())));
            }
            $battles = $battleQuery->orderBy('id')->lockForUpdate()->get();
            if ($observed->dungeon_run_id !== null) {
                DungeonRun::whereKey($observed->dungeon_run_id)->lockForUpdate()->first();
            }
            $session = DungeonSession::with(['dungeon', 'run'])->whereKey($observed->id)->lockForUpdate()->first();
            $stageExpired = $session?->run?->status === DungeonRunStatus::ACTIVE
                && $session->run->stage_expires_at !== null && now()->gt($session->run->stage_expires_at);
            if ($session === null || (! $session->isExpired() && ! $stageExpired)) {
                return false;
            }
            $returnLocationId = $this->returnLocationId($session);
            $activeIds = $session->dungeon_run_id === null ? [$session->user_id] : DungeonSession::where('dungeon_run_id', $session->dungeon_run_id)->pluck('user_id')->all();
            foreach ($battles as $battle) {
                BattleDetail::where('battle_id', $battle->id)->whereIn('user_id', $activeIds)
                    ->update(['status' => BattleDetailStatus::DEATH]);
                if (! BattleDetail::where('battle_id', $battle->id)
                    ->whereNotNull('user_id')->where('status', BattleDetailStatus::LIFE)->exists()) {
                    $battle->update(['status' => BattleStatus::FINISH]);
                }
            }
            if ($session->dungeon_run_id !== null) {
                $root = DungeonSession::where('dungeon_run_id', $session->dungeon_run_id)->whereNull('primary_session_id')->lockForUpdate()->first() ?? $session;
                $this->runs->markRunFailed($session, 'Время этапа истекло.');
                $this->spawner->cleanupSessionMonsters($root, force: true);
                User::whereIn('id', $activeIds)->update(['prev_location_id' => DB::raw('location_id'), 'location_id' => $returnLocationId]);
                DungeonSession::where('dungeon_run_id', $session->dungeon_run_id)->delete();
            } else {
                $lockedUser = User::without('player')->findOrFail($user->id);
                $this->teleportUser($lockedUser, $returnLocationId);
                $this->spawner->cleanupSessionMonsters($session);
                $this->sessionRepository->delete($session);
                $this->dispatchClosed($session);
            }
            DB::afterCommit(function () use ($activeIds): void {
                foreach ($activeIds as $id) {
                    UserLocationChanged::dispatch((int) $id);
                }
            });
            $user->location_id = $returnLocationId;

            return true;
        });
    }

    public function handlePlayerDeath(Player $player): ?string
    {
        $player->loadMissing('user');
        $user = $player->user;

        if ($user === null) {
            return null;
        }

        $session = $this->sessionRepository->findByUserId($user->id);

        if ($session === null) {
            return null;
        }

        if ($session->isExpired()) {
            $this->expireSessionIfNeeded($user);

            return 'Время похода истекло. Вы перенесены из данжа.';
        }

        $dungeon = $session->dungeon;

        return match ($dungeon->death_behavior) {
            DungeonDeathBehavior::EXIT => $this->handleDeathExit($user, $session),
            DungeonDeathBehavior::RETURN_TO_START => $this->handleDeathReturnToStart($user, $dungeon),
            DungeonDeathBehavior::KICK_CAN_REENTER => $this->handleDeathKickCanReenter($user, $dungeon),
        };
    }

    /** Бесконечный данж: следующая волна по кнопке в центре арены. */
    public function startNextEndlessWave(User $user): int
    {
        $observed = $this->sessionRepository->findByUserId($user->id);
        if ($observed === null || ! $observed->dungeon?->isEndless()) {
            throw new RuntimeException('Вы не в бесконечном данже.');
        }
        if ($observed->isExpired()) {
            $this->expireSessionIfNeeded($user);

            throw new RuntimeException('Время похода истекло.');
        }
        $ids = $this->sessionUserIds($observed);

        return $this->transactionManager->run(function () use ($observed, $ids, $user): int {
            $this->lockSessionUsers($ids);
            $root = DungeonSession::with('dungeon')->whereKey($observed->monsterSessionId())->lockForUpdate()->firstOrFail();
            $lockedUser = User::without('player')->findOrFail($user->id);

            return $this->endlessWaveService->startNextWave($root, $lockedUser);
        });
    }

    public function tryAdvanceSurvivalWave(DungeonSession $session, Location $location): void
    {
        $ids = $this->sessionUserIds($session);
        $this->transactionManager->run(function () use ($session, $location, $ids): void {
            $this->lockSessionUsers($ids);
            if ($session->dungeon_run_id !== null) {
                $run = DungeonRun::whereKey($session->dungeon_run_id)->lockForUpdate()->first();
                if ($run === null || $run->status !== DungeonRunStatus::ACTIVE) {
                    return;
                }
            }
            $session = DungeonSession::whereKey($session->monsterSessionId())->lockForUpdate()->first();
            if ($session === null || $session->isCompleted() || $session->isExpired()) {
                return;
            }
            $this->advanceSurvivalWaveLocked($session, $location);
        });
    }

    private function advanceSurvivalWaveLocked(DungeonSession $session, Location $location): void
    {
        $dungeon = $location->dungeon;

        if ($dungeon !== null && $dungeon->isEndless()) {
            $this->endlessWaveService->settleIfCleared($session);

            return;
        }

        if ($dungeon === null || ! $dungeon->isSurvival() || $dungeon->wave_count === null) {
            return;
        }

        if ($location->id !== $dungeon->first_location_id) {
            return;
        }

        $dungeonSessionId = $session->monsterSessionId();

        $hasActive = MonsterOnLocation::query()
            ->where('location_id', $location->id)
            ->where('dungeon_session_id', $dungeonSessionId)
            ->where('active', 1)
            ->exists();

        if ($hasActive) {
            return;
        }

        if ($session->current_wave >= $dungeon->wave_count) {
            if ($session->dungeon_run_id !== null) {
                $this->runs->completeSharedRun($session);
            } elseif ($this->sessionRepository->markCompleted($session)) {
                $this->rewardService->grant($dungeon, $session->user);
            }

            return;
        }

        $session = $this->sessionRepository->incrementWave($session);
        if ($session->dungeon_run_id !== null) {
            DungeonSession::where('dungeon_run_id', $session->dungeon_run_id)->where('id', '!=', $session->id)->update(['current_wave' => $session->current_wave]);
        }

        $location->load('monsters');
        $this->spawner->spawnWaveOnLocation($location, $dungeonSessionId);
    }

    private function sessionUserIds(DungeonSession $session): array
    {
        return ($session->dungeon_run_id === null ? DungeonSession::where('id', $session->monsterSessionId())->orWhere('primary_session_id', $session->monsterSessionId())->pluck('user_id') : DungeonRunParticipant::where('dungeon_run_id', $session->dungeon_run_id)->pluck('user_id')->push($session->user_id))
            ->filter()->unique()->sort()->values()->all();
    }

    private function lockSessionUsers(array $ids): void
    {
        foreach ($ids as $id) {
            User::without('player')->whereKey($id)->lockForUpdate()->firstOrFail();
        }
    }

    public function spawnWaveOnLocation(Location $location, int $sessionId): void
    {
        $this->spawner->spawnWaveOnLocation($location, $sessionId);
    }

    private function handleDeathExit(User $user, DungeonSession $session): string
    {
        $returnLocationId = $this->returnLocationId($session);

        $this->transactionManager->run(function () use ($user, $session, $returnLocationId) {
            $this->teleportUser($user, $returnLocationId);
            $this->spawner->cleanupSessionMonsters($session);
            $this->sessionRepository->delete($session);
            $this->dispatchClosed($session);
        });

        return 'Смерть завершила поход. Вы выброшены из данжа.';
    }

    private function handleDeathReturnToStart(User $user, Dungeon $dungeon): string
    {
        $returnLocationId = $dungeon->death_return_location_id
            ?? $dungeon->first_location_id
            ?? $dungeon->return_location_id
            ?? 6;

        $this->transactionManager->run(function () use ($user, $returnLocationId) {
            $this->teleportUser($user, $returnLocationId);
        });

        return 'После смерти вы вернулись к началу данжа.';
    }

    private function handleDeathKickCanReenter(User $user, Dungeon $dungeon): string
    {
        $returnLocationId = $dungeon->death_return_location_id
            ?? $dungeon->return_location_id
            ?? 6;

        $this->transactionManager->run(function () use ($user, $returnLocationId) {
            $this->teleportUser($user, $returnLocationId);
        });

        return 'Вы выброшены из данжа, но можете вернуться, пока не истекло время похода.';
    }

    private function createSession(Dungeon $dungeon, int $userId, ?int $primarySessionId = null, ?int $runId = null): DungeonSession
    {
        $expiresAt = $dungeon->hasDungeonTimer()
            ? Carbon::now()->addSeconds($dungeon->time_limit_seconds)
            : null;

        return $this->sessionRepository->create($dungeon, $userId, $expiresAt, $primarySessionId, $runId);
    }

    /** Сессия может помнить, откуда вошёл игрок (Сокровищница богов); иначе — выход подземелья. */
    private function returnLocationId(DungeonSession $session): int
    {
        return (int) ($session->return_location_id ?? $session->dungeon?->return_location_id ?? 6);
    }

    private function dispatchClosed(DungeonSession $session): void
    {
        if ($session->dungeon_run_id === null) {
            DungeonSessionClosed::dispatch((int) $session->user_id, (int) $session->id, (int) $session->dungeon_id);
        }
    }

    private function teleportUser(User $user, int $locationId): void
    {
        $user->location_id = $locationId;
        $user->save();
    }
}
