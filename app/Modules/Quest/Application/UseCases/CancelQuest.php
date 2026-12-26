<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\UseCases;

use App\Modules\Quest\Application\DTOs\QuestActionResultDTO;
use App\Modules\Quest\Application\Services\QuestDeliverItems;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Enums\QuestType;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayer;
use App\Modules\Reputation\Application\Services\ReputationService;
use App\Modules\Reputation\Infrastructure\Persistence\Models\ReputationTierQuest;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Отказаться от личного квеста: выданные для доставки предметы забираются, прогресс удаляется.
 * Отказ от репутационного задания запускает кулдаун репутации. Вызывается под блокировкой QuestActionTransaction.
 */
final class CancelQuest
{
    public function __construct(
        private readonly QuestDeliverItems $deliverItems,
        private readonly ReputationService $reputation,
    ) {}

    public function execute(User $user, int $questPlayerId): QuestActionResultDTO
    {
        $player = $user->player;

        $questPlayer = QuestPlayer::where('player_id', $player->id)
            ->where('id', $questPlayerId)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->with('quest.objectives.shareItem')
            ->firstOrFail();

        DB::transaction(function () use ($questPlayer, $player) {
            $this->deliverItems->takeBack($player->user, $questPlayer->quest);

            $questPlayer->objectives()->delete();
            $questPlayer->delete();
        });

        if ($questPlayer->quest->type !== QuestType::REPUTATION) {
            return QuestActionResultDTO::ok();
        }

        $reputation = ReputationTierQuest::where('quest_id', $questPlayer->quest->id)
            ->with('tier')
            ->first()
            ?->tier
            ->reputation;

        if ($reputation === null) {
            return QuestActionResultDTO::ok();
        }

        $this->reputation->getOrCreate($player, $reputation)->update(['last_completed_at' => now()]);

        return QuestActionResultDTO::ok(resetReputationOfferId: (int) $reputation->id);
    }
}
