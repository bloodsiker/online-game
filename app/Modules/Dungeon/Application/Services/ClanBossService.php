<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Dungeon\Domain\Events\ClanBossDefeated;
use App\Modules\Dungeon\Domain\Events\ClanBossRunStarted;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossContribution;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossCooldown;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRunStage;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonStage;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossDefeatLog;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Асинхронный клан-босс: общий HP на весь клан, боссы идут по очереди.
 *
 * Методы assertCanHit/recordHit/handleStageKill рассчитаны на вызов внутри
 * транзакции боя (FightOrchestrator) и сами транзакций не открывают.
 * openRun/expireOverdue открывают собственные транзакции.
 */
final class ClanBossService
{
    private readonly ClanBossStages $stages;

    private readonly ClanBossHitLimits $hitLimits;

    public function __construct(
        private readonly BackpackService $backpackService,
        private readonly ClanBossRewardService $rewardService,
        ?ClanBossStages $stages = null,
        ?ClanBossHitLimits $hitLimits = null,
    ) {
        $this->stages = $stages ?? new ClanBossStages($rewardService);
        $this->hitLimits = $hitLimits ?? new ClanBossHitLimits;
    }

    public function findActiveRun(Dungeon $dungeon, int $clanId): ?ClanBossRun
    {
        return ClanBossRun::query()
            ->where('dungeon_id', $dungeon->id)
            ->where('clan_id', $clanId)
            ->where('status', ClanBossRun::STATUS_ACTIVE)
            ->orderByDesc('id')
            ->first();
    }

    public function findActiveRunForClan(int $clanId): ?ClanBossRun
    {
        return ClanBossRun::query()
            ->with('dungeon')
            ->where('clan_id', $clanId)
            ->where('status', ClanBossRun::STATUS_ACTIVE)
            ->orderByDesc('id')
            ->first();
    }

    public function openRun(Structure $structure, User $user): ClanBossRun
    {
        if (! $structure->isClanBoss()) {
            throw new RuntimeException('Это не логово кланового босса.');
        }

        $structure->loadMissing('clanBossDungeon');
        $dungeon = $structure->clanBossDungeon;

        if ($dungeon === null || ! $dungeon->isClanBoss() || ! $dungeon->is_active) {
            throw new RuntimeException('Клан-босс здесь ещё не настроен.');
        }
        if ($structure->location_id === null) {
            throw new RuntimeException('У логова кланового босса не указана локация.');
        }

        return DB::transaction(function () use ($structure, $dungeon, $user): ClanBossRun {
            // Serializes run creation for this clan. Without locking a stable parent
            // row, two simultaneous requests could both pass the active-run check.
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedClanId = ClanMember::query()
                ->where('user_id', $lockedUser->id)
                ->value('clan_id');
            if ($lockedClanId === null) {
                throw new RuntimeException('Вы не состоите в клане.');
            }
            $clan = Clan::query()->whereKey($lockedClanId)->lockForUpdate()->firstOrFail();
            if (! $clan->hasPaidTax()) {
                throw new RuntimeException(__('clan.boss_tax_required'));
            }
            $membership = ClanMember::query()
                ->with('role')
                ->where('clan_id', $clan->id)
                ->where('user_id', $lockedUser->id)
                ->lockForUpdate()
                ->first();
            if ($membership === null) {
                throw new RuntimeException('Вы не состоите в клане.');
            }
            if (! $membership->role->hasPermission(ClanPermission::START_CLAN_BOSS) && (int) $clan->owner_id !== (int) $lockedUser->id) {
                throw new RuntimeException('У вас нет прав начинать бой с клан-боссом.');
            }

            if ((int) $lockedUser->location_id !== (int) $structure->location_id) {
                throw new RuntimeException('Открыть поход можно только у логова кланового босса.');
            }

            $lockedUser->loadMissing('player');
            if ($lockedUser->player === null || (int) $lockedUser->player->lvl < (int) $dungeon->min_level) {
                throw new RuntimeException(sprintf('Для похода нужен уровень %d.', $dungeon->min_level));
            }

            $exists = $this->findActiveRun($dungeon, (int) $clan->id);
            if ($exists !== null) {
                throw new RuntimeException('У клана уже открыт поход на этого босса.');
            }

            $stages = DungeonStage::query()
                ->where('dungeon_id', $dungeon->id)
                ->orderBy('number')
                ->get();
            $firstStage = $stages->first();
            if ($firstStage === null) {
                throw new RuntimeException('У данжа нет этапов-боссов.');
            }

            // A run contains the complete ordered boss chain. Check cooldowns for
            // every boss up front, not just stage one, so later-stage cooldowns
            // cannot be silently bypassed by starting a fresh run.
            foreach ($stages as $stage) {
                $this->assertClanCooldownPassed($stage, (int) $clan->id);
            }

            if ($dungeon->requiresKey()) {
                $key = $this->backpackService->getItem($lockedUser, $dungeon->entryItem);
                if ($key === null) {
                    throw new RuntimeException('Нет ключа для открытия похода.');
                }
                $this->backpackService->removeItemByShareItem($lockedUser, $dungeon->entryItem, 1);
            }

            $run = ClanBossRun::query()->create([
                'dungeon_id' => $dungeon->id,
                'clan_id' => $clan->id,
                'opened_by_user_id' => $lockedUser->id,
                'status' => ClanBossRun::STATUS_ACTIVE,
                'started_at' => now(),
                'expires_at' => $dungeon->time_limit_seconds !== null
                    ? now()->addSeconds($dungeon->time_limit_seconds)
                    : null,
            ]);

            $firstStageState = $this->stages->spawnStage($run->fresh(), $firstStage);
            $run->update(['current_stage_id' => $firstStage->id]);
            $firstStageState->loadMissing('bossInstance.monster');
            $bossMonster = $firstStageState->bossInstance?->monster;
            ClanBossRunStarted::dispatch(
                clanId: (int) $clan->id,
                dungeonNameTranslations: $dungeon->getTranslations('name'),
                bossNameTranslations: $bossMonster?->getTranslations('name') ?? ['ru' => 'босс'],
            );

            return $run->fresh();
        });
    }

    /**
     * Проверки перед ударом. Возвращает залоченное состояние этапа.
     *
     * @throws RuntimeException
     */
    public function assertCanHit(User $user, MonsterOnLocation $boss): ClanBossRunStage
    {
        return $this->hitLimits->assertCanHit($user, $boss);
    }

    public function recordHit(User $user, ClanBossRunStage $stageState, int $damage): void
    {
        $this->hitLimits->recordHit($user, $stageState, $damage);
    }

    /** @return array{hits_left: int, batch_size: int, cooldown_until: ?CarbonInterface} */
    public function playerAttackBatchStatus(ClanBossRun $run, User $user): array
    {
        return $this->hitLimits->playerAttackBatchStatus($run, $user);
    }

    /**
     * Сколько ударов по этому боссу осталось в текущем пакете у игрока.
     * Возвращает null, если инстанс не относится к клановому боссу.
     */
    public function hitsLeftFor(MonsterOnLocation $boss, User $user): ?int
    {
        return $this->hitLimits->hitsLeftFor($boss, $user);
    }

    /**
     * Удобный вариант hitsLeftFor() для вызова из любого места, где под рукой
     * есть BattleDetail (например, атакуемый моб боя), а не сам инстанс босса.
     */
    public function hitsLeftForBattleDetail(?BattleDetail $randomAttackedMonster, User $user): ?int
    {
        return $this->hitLimits->hitsLeftForBattleDetail($randomAttackedMonster, $user);
    }

    /**
     * Убийство общего инстанса. Идемпотентно: повторные вызовы (добивания
     * из соседних боев) тихо завершаются без двойных наград.
     */
    public function handleStageKill(MonsterOnLocation $boss, Player $killer, ?int $battleId, AttackResultDTO $log): void
    {
        $boss = MonsterOnLocation::query()->whereKey($boss->id)->lockForUpdate()->firstOrFail();
        $stageState = ClanBossRunStage::query()
            ->whereKey($boss->clan_boss_stage_state_id)
            ->lockForUpdate()
            ->firstOrFail();

        if (! $stageState->isActive()) {
            return;
        }

        $run = ClanBossRun::query()->whereKey($stageState->clan_boss_run_id)->lockForUpdate()->firstOrFail();
        if (! $run->isActive()) {
            return;
        }

        $boss->active = 0;
        $boss->save();

        $stageState->update([
            'status' => ClanBossRunStage::STATUS_KILLED,
            'killed_at' => now(),
        ]);

        $monster = $boss->monster;
        $killer->loadMissing('user');

        BossDefeatLog::create([
            'battle_id' => $battleId,
            'monster_id' => $monster->id,
            'player_id' => $killer->id,
            'turns_taken' => 0,
            'mechanics_triggered' => [],
            'final_phase' => $boss->current_phase ?? 1,
        ]);

        $summary = $this->rewardService->grantForStage($run, $stageState, $monster, $killer->user);
        ClanBossDefeated::dispatch(
            clanId: (int) $run->clan_id,
            bossNameTranslations: $monster->getTranslations('name'),
            muteAnnouncement: (bool) $monster->mute_defeat_announcement,
        );

        if ($stageState->stage->clan_cooldown_seconds !== null) {
            ClanBossCooldown::query()->updateOrCreate(
                [
                    'dungeon_stage_id' => $stageState->dungeon_stage_id,
                    'clan_id' => $run->clan_id,
                ],
                ['available_at' => now()->addSeconds($stageState->stage->clan_cooldown_seconds)],
            );
        }

        $log->log(sprintf(
            '<p><b class="color-legendary">🏆 Клан-босс %s повержен! Награду получили: %d.</b></p>',
            e($monster->name),
            $summary['qualified'],
        ));

        $this->stages->advanceToNextStage($run, $stageState, $log);
    }

    /**
     * @return list<array{user: ?User, damage: int, hits: int, rewarded: bool}>
     */
    public function ratingForStage(int $runId, int $stageId, int $limit = 20): array
    {
        return ClanBossContribution::query()
            ->with('user')
            ->where('clan_boss_run_id', $runId)
            ->where('dungeon_stage_id', $stageId)
            ->orderByDesc('damage')
            ->limit($limit)
            ->get()
            ->map(fn (ClanBossContribution $row): array => [
                'user' => $row->user,
                'damage' => (int) $row->damage,
                'hits' => (int) $row->hits,
                'rewarded' => (bool) $row->rewarded,
            ])
            ->all();
    }

    /** @return list<array{user: ?User, damage: int, hits: int, rewarded: bool}> */
    public function ratingForRun(int $runId): array
    {
        return ClanBossContribution::query()
            ->with(['user.player', 'user.clanMembership.clan'])
            ->selectRaw('user_id, SUM(damage) AS total_damage, SUM(hits) AS total_hits, MAX(rewarded) AS received_reward')
            ->where('clan_boss_run_id', $runId)
            ->groupBy('user_id')
            ->orderByDesc('total_damage')
            ->orderBy('user_id')
            ->get()
            ->map(fn (ClanBossContribution $row): array => [
                'user' => $row->user,
                'damage' => (int) $row->total_damage,
                'hits' => (int) $row->total_hits,
                'rewarded' => (bool) $row->received_reward,
            ])
            ->all();
    }

    public function myContribution(int $runId, int $stageId, int $userId): ?ClanBossContribution
    {
        return ClanBossContribution::query()
            ->where('clan_boss_run_id', $runId)
            ->where('dungeon_stage_id', $stageId)
            ->where('user_id', $userId)
            ->first();
    }

    public function expireOverdue(CarbonInterface $now): int
    {
        return $this->stages->expireOverdue($now);
    }

    private function assertClanCooldownPassed(DungeonStage $stage, int $clanId): void
    {
        $cooldown = ClanBossCooldown::query()
            ->where('dungeon_stage_id', $stage->id)
            ->where('clan_id', $clanId)
            ->first();

        if ($cooldown !== null && $cooldown->available_at !== null && now()->lt($cooldown->available_at)) {
            throw new RuntimeException(sprintf(
                'Босс будет доступен через %d сек.',
                now()->diffInSeconds($cooldown->available_at),
            ));
        }
    }
}
