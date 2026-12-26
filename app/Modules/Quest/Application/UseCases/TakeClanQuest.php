<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\UseCases;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Clan\Domain\Enums\ClanLogAction;
use App\Modules\Clan\Domain\Services\ClanLogService;
use App\Modules\Quest\Application\DTOs\QuestActionResultDTO;
use App\Modules\Quest\Application\Services\QuestDeliverItems;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Services\QuestStageRuntimeService;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Принять клановый квест: прогресс общий на клан, принимает один участник. Вызывается под блокировкой QuestActionTransaction. */
final class TakeClanQuest
{
    public function __construct(
        private readonly QuestStageRuntimeService $stageRuntime,
        private readonly QuestDeliverItems $deliverItems,
        private readonly ClanLogService $clanLog,
        private readonly ChatService $chat,
    ) {}

    public function execute(User $user, Quest $quest): QuestActionResultDTO
    {
        $clanMembership = $user->clanMembership;
        if (! $clanMembership) {
            return QuestActionResultDTO::fail('Вы не состоите в клане.');
        }

        $clan = $clanMembership->clan;

        $existing = QuestClanProgress::where('clan_id', $clan->id)
            ->where('quest_id', $quest->id)
            ->first();

        if ($existing?->status === QuestPlayerStatus::IN_PROGRESS) {
            return QuestActionResultDTO::fail('Клан уже выполняет этот квест.');
        }

        // Repeatable on cooldown
        if ($existing
            && $existing->status === QuestPlayerStatus::COMPLETED
            && $existing->reset_at
            && now()->lt($existing->reset_at)
        ) {
            $diff = now()->diffForHumans($existing->reset_at, ['parts' => 2]);

            return QuestActionResultDTO::fail("Клановый квест будет доступен через {$diff}.");
        }

        // Check this user has no active clan quest already
        $activeExists = QuestClanProgress::where('user_id', $user->id)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->exists();

        if ($activeExists) {
            return QuestActionResultDTO::fail('У вас уже есть активный клановый квест.');
        }

        DB::transaction(function () use ($user, $clan, $quest, $existing) {
            $firstStage = $quest->firstStage();

            if ($existing) {
                // Reset repeatable
                $existing->objectives()->delete();
                $existing->update([
                    'user_id' => $user->id,
                    'revision' => (int) $existing->revision + 1,
                    'status' => QuestPlayerStatus::IN_PROGRESS,
                    ...$this->stageRuntime->stateFor($firstStage),
                    'completed_at' => null,
                    'reset_at' => null,
                ]);
                $progress = $existing;
                $stageId = $firstStage?->id;
            } else {
                $progress = QuestClanProgress::create([
                    'quest_id' => $quest->id,
                    'clan_id' => $clan->id,
                    'user_id' => $user->id,
                    ...$this->stageRuntime->stateFor($firstStage),
                ]);
                $stageId = $progress->current_stage_id;
            }

            foreach ($quest->objectives as $objective) {
                QuestClanObjective::create([
                    'quest_clan_progress_id' => $progress->id,
                    'quest_objective_id' => $objective->id,
                ]);
            }
            $this->deliverItems->give($user, $quest, $stageId);

            $this->clanLog->write(
                $clan,
                $user,
                ClanLogAction::QUEST_STARTED,
                'Квест: '.$quest->getTranslation('title', 'ru', false),
            );
        });

        DB::afterCommit(fn () => $this->chat->sendQuestToUser($user, new LocalizedChatMessage('chat.clan_quest_started', ['title' => LocalizedChatMessage::contentName($quest, 'title')])));

        return QuestActionResultDTO::ok();
    }
}
