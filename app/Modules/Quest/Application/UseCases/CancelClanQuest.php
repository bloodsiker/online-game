<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\UseCases;

use App\Modules\Clan\Domain\Enums\ClanLogAction;
use App\Modules\Clan\Domain\Services\ClanLogService;
use App\Modules\Quest\Application\DTOs\QuestActionResultDTO;
use App\Modules\Quest\Application\Services\QuestDeliverItems;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Отменить клановый квест — только лидер клана. Предметы доставки забираются у принявшего. */
final class CancelClanQuest
{
    public function __construct(
        private readonly QuestDeliverItems $deliverItems,
        private readonly ClanLogService $clanLog,
    ) {}

    public function execute(User $user, int $progressId): QuestActionResultDTO
    {
        $clanMembership = $user->clanMembership;
        if (! $clanMembership) {
            return QuestActionResultDTO::fail('Вы не состоите в клане.', 403);
        }

        $clan = $clanMembership->clan;

        if ((int) $clan->owner_id !== $user->id) {
            return QuestActionResultDTO::fail('Только лидер клана может отменить квест.', 403);
        }

        $progress = QuestClanProgress::where('clan_id', $clan->id)
            ->where('id', $progressId)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->with('quest.objectives.shareItem', 'user')
            ->firstOrFail();

        DB::transaction(function () use ($user, $clan, $progress) {
            // Remove deliver items from the acceptor's backpack
            if ($progress->user) {
                $this->deliverItems->takeBack($progress->user, $progress->quest);
            }

            $progress->objectives()->delete();
            $progress->delete();

            $this->clanLog->write(
                $clan,
                $user,
                ClanLogAction::QUEST_CANCELLED,
                'Квест: '.$progress->quest->getTranslation('title', 'ru', false),
            );
        });

        return QuestActionResultDTO::ok();
    }
}
