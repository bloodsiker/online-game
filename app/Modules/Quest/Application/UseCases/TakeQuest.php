<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\UseCases;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Quest\Application\DTOs\QuestActionResultDTO;
use App\Modules\Quest\Application\Services\QuestDeliverItems;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Services\QuestStageRuntimeService;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayer;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayerObjective;
use App\Modules\Reputation\Application\Services\ReputationService;
use App\Modules\Reputation\Infrastructure\Persistence\Models\ReputationTier;
use App\Modules\Reputation\Infrastructure\Persistence\Models\ReputationTierQuest;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Взять квест у NPC: первый раз, повторно (повторяемый / репутационный после кулдауна) или клановый.
 * Вызывается под блокировкой QuestActionTransaction.
 */
final class TakeQuest
{
    public function __construct(
        private readonly MapInfluenceRequirementService $influenceRequirements,
        private readonly ReputationService $reputation,
        private readonly QuestProgressService $progress,
        private readonly QuestStageRuntimeService $stageRuntime,
        private readonly QuestDeliverItems $deliverItems,
        private readonly ChatService $chat,
        private readonly TakeClanQuest $takeClanQuest,
    ) {}

    public function execute(User $user, Quest $quest): QuestActionResultDTO
    {
        $player = $user->player;

        if (! $this->influenceRequirements->allowsQuest($user->id, $quest->id)) {
            return QuestActionResultDTO::fail('Для этого задания недостаточно влияния на территории.');
        }

        if ($quest->isClan()) {
            return $this->takeClanQuest->execute($user, $quest);
        }

        // Квест-подвиг нельзя взять прямым запросом до достижения его тира.
        $featTier = ReputationTier::query()
            ->with('reputation')
            ->where('feat_quest_id', $quest->id)
            ->first();

        if ($featTier) {
            $points = $this->reputation->getOrCreate($player, $featTier->reputation)->points;

            if ($points < $featTier->min_points) {
                return QuestActionResultDTO::fail("Квест-подвиг доступен с {$featTier->min_points} очков репутации.");
            }
        }

        $existingQuestPlayer = QuestPlayer::where('player_id', $player->id)
            ->where('quest_id', $quest->id)
            ->first();

        // Репутационные задания выдаются снова и снова (между ними — кулдаун репутации), поэтому ранее
        // выполненный квест берётся заново так же, как повторяемый. Подвиг (feat) — разовый.
        $isReputationRerun = $existingQuestPlayer?->status === QuestPlayerStatus::COMPLETED
            && $quest->type->isReputation()
            && ! $featTier;

        if ($isReputationRerun) {
            $reputation = ReputationTierQuest::query()->where('quest_id', $quest->id)->with('tier.reputation')->first()?->tier?->reputation;
            if ($reputation !== null && ! $this->reputation->canTakeQuest($player, $reputation)) {
                return QuestActionResultDTO::fail('Задания этой репутации сейчас недоступны.');
            }
        }

        if ($existingQuestPlayer
            && $existingQuestPlayer->status === QuestPlayerStatus::COMPLETED
            && ($quest->isRepeatable() || $isReputationRerun)
        ) {
            return $this->restart($user, $quest, $existingQuestPlayer);
        }

        // Already in progress or completed (one_time/main)
        if ($existingQuestPlayer) {
            return QuestActionResultDTO::ok();
        }

        // Check parent quest is completed
        if ($quest->after_quest_id) {
            $afterDone = QuestPlayer::where('player_id', $player->id)
                ->where('quest_id', $quest->after_quest_id)
                ->where('status', QuestPlayerStatus::COMPLETED)
                ->exists();

            if (! $afterDone) {
                return QuestActionResultDTO::fail('Для взятия этого квеста необходимо выполнить предыдущий квест.');
            }
        }

        // Цели «принести предмет» засчитываются по рюкзаку (syncBackpackItemObjectives) — брать квест можно с пустыми руками.
        $itemGate = $this->progress->resolveItemGate($user, $quest);

        DB::transaction(function () use ($player, $user, $quest, $itemGate) {
            $firstStage = $quest->firstStage();
            $questPlayer = QuestPlayer::create([
                'player_id' => $player->id,
                'quest_id' => $quest->id,
                ...$this->stageRuntime->stateFor($firstStage),
            ]);

            foreach ($quest->objectives as $objective) {
                QuestPlayerObjective::create([
                    'quest_player_id' => $questPlayer->id,
                    'quest_objective_id' => $objective->id,
                    'amount' => $itemGate->initialAmountFor($objective),
                ]);
            }

            // Give deliver items for first stage only (or all if non-staged)
            $this->deliverItems->give($user, $quest, $questPlayer->current_stage_id);
        });

        $this->announceStart($user, $quest);

        return QuestActionResultDTO::ok();
    }

    /** Повторяемый или репутационный квест после кулдауна — тот же прогресс начинается заново. */
    private function restart(User $user, Quest $quest, QuestPlayer $questPlayer): QuestActionResultDTO
    {
        if ($questPlayer->reset_at && now()->lt($questPlayer->reset_at)) {
            $diff = now()->diffForHumans($questPlayer->reset_at, ['parts' => 2]);

            return QuestActionResultDTO::fail("Квест будет доступен через {$diff}.");
        }

        $owner = $questPlayer->player->user;
        $itemGate = $this->progress->resolveItemGate($owner, $quest);
        DB::transaction(function () use ($questPlayer, $quest, $itemGate, $owner) {
            $firstStage = $quest->firstStage();
            $questPlayer->objectives()->delete();
            $questPlayer->update([
                'status' => QuestPlayerStatus::IN_PROGRESS,
                'revision' => (int) $questPlayer->revision + 1,
                ...$this->stageRuntime->stateFor($firstStage),
                'completed_at' => null,
                'reset_at' => null,
            ]);
            foreach ($quest->objectives as $objective) {
                QuestPlayerObjective::create([
                    'quest_player_id' => $questPlayer->id,
                    'quest_objective_id' => $objective->id,
                    'amount' => $itemGate->initialAmountFor($objective),
                ]);
            }
            // Give deliver items for new run (first stage only if staged)
            $this->deliverItems->give($owner, $quest, $firstStage?->id);
        });

        $this->announceStart($user, $quest);

        return QuestActionResultDTO::ok();
    }

    private function announceStart(User $user, Quest $quest): void
    {
        DB::afterCommit(fn () => $this->chat->sendQuestToUser($user, new LocalizedChatMessage('chat.quest_started', ['title' => LocalizedChatMessage::contentName($quest, 'title')])));
    }
}
