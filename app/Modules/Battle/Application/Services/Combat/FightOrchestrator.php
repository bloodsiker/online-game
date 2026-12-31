<?php

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightDTO;
use App\Modules\Battle\Application\Services\Battle\BattleActionLocks;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\Combat\Boss\BossMechanicsService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossPhaseService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossRevivalService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossShieldService;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRoundHit;
use App\Modules\Dungeon\Application\Services\ClanBossService;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\FatigueService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Application\UseCases\AutoCompleteClanQuest;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

readonly class FightOrchestrator
{
    public function __construct(
        private BattleRepository $battleRepository,
        private AttackService $attackService,
        private PlayerDeathService $playerDeathService,
        private MonsterAttackService $monsterAttackService,
        private BattleFinishService $finishService,
        private BossMechanicsService $bossMechanicsService,
        private BossPhaseService $bossPhaseService,
        private BossShieldService $shieldService,
        private BattleEffectService $effectService,
        private ClanBossService $clanBossService,
        private readonly BattleActionLocks $actionLocks,
        private readonly TrainingDummyService $trainingDummies,
        private readonly FatigueService $fatigue,
        private readonly BossRevivalService $bossRevival,
        private readonly AutoCompleteClanQuest $autoCompleteClanQuest,
    ) {}

    public function attack(int $id, int $monsterId, int $action): FightDTO
    {
        $userIds = $this->actionLocks->userIds($id, Auth::id());

        // При дедлоке внутри начисления кланового опыта MySQL откатывает весь раунд.
        return DB::transaction(function () use ($id, $monsterId, $action, $userIds) {
            $user = $this->actionLocks->users($userIds)->get(Auth::id());
            $player = Player::query()
                ->whereKey($user->player->id)
                ->lockForUpdate()
                ->firstOrFail();
            // Лочимо рядок бою: другий паралельний attack чекає тут,
            // тому increment('rounds') і round_number послідовні.
            $battle = Battle::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if(
                $battle->status->isFinish() || (int) $battle->location_id !== (int) $user->location_id,
                409,
                __('Вы уже покинули этот бой.'),
            );

            // Юзер тут не потрібен (фіналізатор смерті його не читає) —
            // вантажимо лише рядок учасника, щоб не тягнути users+player+race на кожен удар.
            $attackedPlayer = BattleDetail::query()
                ->where([
                    'battle_id' => $battle->id,
                    'user_id' => $user->id,
                ])
                ->lockForUpdate()
                ->first();
            abort_if(
                $attackedPlayer === null || $attackedPlayer->status->isDeath(),
                409,
                __('Вы уже покинули этот бой.'),
            );

            $this->fatigue->assertAwake($player);
            $attackedMonster = BattleDetail::query()
                ->where(['battle_id' => $battle->id, 'location_monster_id' => $monsterId])
                ->lockForUpdate()
                ->firstOrFail();

            return $this->resolveRound($user, $player, $battle, $attackedPlayer, $attackedMonster, $action);
        }, attempts: 3);
    }

    /** Resolve the opponent's turn inside the transaction owned by RunAway. */
    public function respondToFailedEscape(User $user, Player $player, Battle $battle, BattleDetail $participant): FightDTO
    {
        $opponent = BattleDetail::query()
            ->where('battle_id', $battle->id)
            ->where('status', BattleDetailStatus::LIFE)
            ->whereHas('locationMonster', fn ($query) => $query->where('active', true)->where('hp_now', '>', 0))
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
        abort_if($opponent === null, 409, __('Этот противник уже побеждён.'));

        return $this->resolveRound($user, $player, $battle, $participant, $opponent, action: null);
    }

    private function resolveRound(
        User $user,
        Player $player,
        Battle $battle,
        BattleDetail $attackedPlayer,
        BattleDetail $attackedMonster,
        ?int $action,
    ): FightDTO {
        abort_if($attackedMonster->status->isDeath(), 409, __('Этот противник уже побеждён.'));

        // Every spawn is shared mutable state, even outside clan-boss battles.
        $locationMonster = MonsterOnLocation::query()->with('monster.effects')
            ->whereKey($attackedMonster->location_monster_id)->lockForUpdate()->firstOrFail();
        abort_if($locationMonster->hp_now <= 0 || ! $locationMonster->active, 409, __('Этот противник уже побеждён.'));
        $attackedMonster->setRelation('locationMonster', $locationMonster);
        $battle->increment('rounds');
        $battleRound = $this->createRound($battle, $user->id, $locationMonster->id);
        $battleLocation = $user->currentLocation;
        $monster = $locationMonster->monster;
        $isBoss = $monster->isBoss();
        $isDummy = $monster->isTrainingDummy();
        $clanBossStage = null;
        if ($locationMonster->isClanBoss()) {
            try {
                $clanBossStage = $this->clanBossService->assertCanHit($user, $locationMonster);
            } catch (\RuntimeException $e) {
                abort(409, $e->getMessage());
            }
        }

        // player log: effects + player attack + boss mechanics + kill events
        $playerLog = new AttackResultDTO;
        if ($action === null) {
            $playerLog->log('<p>'.BattleLogTranslator::format('Вы попытались бежать... не получилось.').'</p>');
        }
        // monster log: only the monster's counterattack
        $monsterLog = new AttackResultDTO;

        if ($isBoss) {
            $this->shieldService->updateShieldDuration($battle, $playerLog);
        }

        $playerIsStunned = $this->effectService->processPlayerEffects($player, $battle, $playerLog);
        $xpMultiplier = (float) ($user->currentLocation->dungeon?->xp_multiplier ?? 1.0);
        $monsterIsStunned = $this->effectService->processMonsterEffects($locationMonster, $battle, $playerLog, $player, $xpMultiplier);

        if ($action !== null && ! $playerIsStunned) {
            $hpBeforeHit = $locationMonster->hp_now;
            $attackLog = $this->attackService->execute($player, $locationMonster, $action, $battle, $xpMultiplier);
            $playerLog->merge($attackLog);

            if ($clanBossStage !== null) {
                $this->clanBossService->recordHit(
                    $user,
                    $clanBossStage,
                    max(0, $hpBeforeHit - $locationMonster->hp_now),
                );
            }
        }

        $monsterHpAfterPlayerAttack = $locationMonster->hp_now;

        if ($isBoss && $locationMonster->hp_now > 0) {
            $this->bossPhaseService->checkAndTriggerPhase($locationMonster, $battle, $playerLog);
            $this->bossMechanicsService->processMechanics($locationMonster, $battle, $player, $playerLog, bossIsControlled: $monsterIsStunned);
        }

        if ($isDummy && $locationMonster->hp_now > 0 && ! $monsterIsStunned
            && $this->monsterAttackService->executeTrainingDummy($player, $locationMonster, $monsterLog)) {
            $this->trainingDummies->recordDodge($battle, $player);
        }

        if ($locationMonster->hp_now > 0 && ! $monsterIsStunned && ! $isDummy) {
            if ($isBoss) {
                $this->monsterAttackService->executeBossAttack($player, $locationMonster, $battle, $monsterLog);
            } else {
                $this->monsterAttackService->execute($player, $locationMonster, $monsterLog);
            }

            // «Контратака»: после уклонения игрок может ударить в ответ (до проверки смерти монстра)
            if ($monsterLog->playerDodged()) {
                $this->attackService->counterAttack($player, $locationMonster, $battle, $xpMultiplier, $monsterLog);
            }
        }

        // «Второе дыхание»: раз за бой при HP < 20% (только если игрок ещё жив)
        $this->attackService->trySecondWind($player, $battle, $monsterLog);

        // Воскрешение босса: сразу в момент смерти, даже если урн, миньонов и соратников в бою уже нет.
        if ($isBoss && $locationMonster->hp_now <= 0) {
            $this->bossRevival->tryRevive($locationMonster, $battle, $playerLog);
        }

        if ($locationMonster->hp_now <= 0) {
            if ($clanBossStage !== null) {
                // Общий инстанс: обычное распределение лута подавлено,
                // награды клану раздаёт ClanBossService (идемпотентно).
                $attackedMonster->status = 0;
                $attackedMonster->save();

                MonsterActiveEffect::where('location_monster_id', $locationMonster->id)->delete();

                $this->clanBossService->handleStageKill($locationMonster, $player, $battle->id, $playerLog);
            } else {
                $this->attackService->handleMonsterDeath($player, $locationMonster, $attackedMonster, $playerLog);

                if ($isBoss) {
                    $this->bossMechanicsService->handleBossDeath($locationMonster, $battle, $player, $playerLog);
                }
            }
        }

        $player->save();
        $playerHpAfterRound = $player->hp_now;

        // «Инстинкт выживания» — классонейтральная пассивка, шанс спастись
        // от смертельного удара с 1 HP вместо смерти. Проверяем здесь —
        // единственная общая точка после применения и своего урона, и
        // ответного удара монстра, где hp_now уже сохранён.
        if ($player->hp_now <= 0 && $this->effectService->rollLethalSurvival($player)) {
            $player->hp_now = 1;
            $player->save();
            $playerHpAfterRound = 1;
            $playerLog->log('<p class="color-buff">Инстинкт выживания спас вас от смерти!</p>');
        }

        $fullLog = (new AttackResultDTO)->merge($playerLog)->merge($monsterLog);

        if ($player->hp_now <= 0) {
            $fightDTO = $this->playerDeathService->handle(
                $player,
                $battle,
                $battleRound,
                $attackedPlayer,
                $attackedMonster,
                $fullLog,
            );

            $this->saveHits($battleRound, $user->id, $attackedMonster->location_monster_id, $playerHpAfterRound, $monsterHpAfterPlayerAttack, $playerLog, $monsterLog, (int) $player->mp_now);
            $this->finishService->checkAndFinish($battle, $battleLocation, $user);

            return $fightDTO;
        }

        $user->save();
        $locationMonster->save();

        $this->attackService->checkLevelUp($player, $playerLog);

        // Клановый квест сдаётся сам, как только добит последний монстр (после всех сохранений игрока).
        if ($locationMonster->hp_now <= 0 && ($completedQuest = $this->autoCompleteClanQuest->execute($user)) !== null) {
            $playerLog->logSide(BattleLogTranslator::format(
                "<p style='margin:2px 0;'><span style='background:#d4edda; border-left:3px solid #28a745; padding:2px 6px; display:inline-block;'>✅ 🏰 Клановый квест <b>«%s»</b> выполнен — награда получена!</span></p>",
                e($completedQuest),
            ));
            $player->refresh();
            $this->attackService->checkLevelUp($player, $playerLog);
        }

        $finishDTO = $this->finishService->checkAndFinish($battle, $battleLocation, $user);

        $fullLog = (new AttackResultDTO)->merge($playerLog)->merge($monsterLog);
        // Текст удара хранится в battle_round_hits; дублировать его в раунде незачем (это половина объёма логов).
        // Раунд без ударов (нет ни игрока, ни монстра) хранит текст у себя, как раньше.
        $fullText = $fullLog->getLog();
        $hasHits = $playerLog->getLog() !== '' || $monsterLog->getLog() !== '';
        $battleRound->action = $hasHits ? '' : $fullText;
        $battleRound->save();

        $this->saveHits($battleRound, $user->id, $attackedMonster->location_monster_id, $playerHpAfterRound, $monsterHpAfterPlayerAttack, $playerLog, $monsterLog, (int) $player->mp_now);

        // В ответе игроку текст нужен сразу: оставляем его в объекте, но не пишем в базу.
        $battleRound->setAttribute('action', $fullText);
        $battleRound->syncOriginalAttribute('action');

        if ($isBoss) {
            $this->saveBossMetadata($battle, $battleRound, $locationMonster);
        }

        return (new FightDTO)
            ->setBattle($finishDTO->battle ?? $battle)
            ->setBattleRound($battleRound)
            ->setAttackedMonster($attackedMonster)
            // fresh() returns the updated scalar state without reloading every
            // relation that was used for the stat calculation in this round.
            ->setPlayer($player->fresh())
            ->setSideLog($fullLog->getSideLog())
            ->setPlayerEffects($fullLog->getPlayerEffects());
    }

    private function createRound(Battle $battle, int $userId, int $monsterId): BattleRound
    {
        $battleRound = new BattleRound;
        $battleRound->battle_id = $battle->id;
        $battleRound->round_number = $battle->rounds;
        $battleRound->user_id = $userId;
        $battleRound->location_monster_id = $monsterId;

        return $battleRound;
    }

    private function saveHits(
        BattleRound $round,
        int $userId,
        int $monsterId,
        int $playerHpAfter,
        int $monsterHpAfter,
        AttackResultDTO $playerLog,
        AttackResultDTO $monsterLog,
        ?int $playerMpAfter = null,
    ): void {
        if ($playerLog->getLog() !== '') {
            BattleRoundHit::create([
                'battle_round_id' => $round->id,
                'participant_type' => 'user',
                'participant_id' => $userId,
                'hp_after' => $playerHpAfter,
                'mp_after' => $playerMpAfter,
                'action' => $playerLog->getLog(),
            ]);
        }

        if ($monsterLog->getLog() !== '') {
            BattleRoundHit::create([
                'battle_round_id' => $round->id,
                'participant_type' => 'monster',
                'participant_id' => $monsterId,
                'hp_after' => $monsterHpAfter,
                'action' => $monsterLog->getLog(),
            ]);
        }
    }

    private function saveBossMetadata(Battle $battle, BattleRound $round, $locationMonster): void
    {
        $metadata = $battle->boss_metadata ?? [];

        $metadata['current_phase'] = $locationMonster->current_phase ?? 1;
        $metadata['mechanics_triggered'] = array_merge(
            $metadata['mechanics_triggered'] ?? [],
            $round->triggered_mechanics ?? []
        );

        $battle->boss_metadata = $metadata;
        $battle->save();
    }
}
