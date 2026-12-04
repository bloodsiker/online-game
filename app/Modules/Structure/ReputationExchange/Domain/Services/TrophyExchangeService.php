<?php

declare(strict_types=1);

namespace App\Modules\Structure\ReputationExchange\Domain\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Reputation\Application\Services\ReputationService;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\ReputationExchange\Application\DTOs\ReputationExchangeResultDTO;
use App\Modules\Structure\ReputationExchange\Application\DTOs\TrophyExchangePageDTO;
use App\Modules\Structure\ReputationExchange\Domain\Contracts\ReputationExchangeStrategy;
use App\Modules\Structure\ReputationExchange\Infrastructure\Persistence\Models\ReputationTrophyExchange;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Обмен «трофей босса → предмет-ресурс». Количество = база трофея × (1 + 10% за каждый
 * пройденный порог репутации). Пороги берутся из уровней (tiers) самой репутации.
 */
readonly class TrophyExchangeService implements ReputationExchangeStrategy
{
    private const BONUS_PERCENT_PER_RANK = 10;

    public function __construct(
        private ReputationService $reputationService,
        private BackpackService $backpackService,
        private ChatService $chatService,
    ) {}

    public function getPageData(User $user, Structure $structure): array
    {
        $reputation = $this->reputation($structure);
        $points = (int) $this->reputationService->getOrCreate($user->player, $reputation)->points;
        $rank = $this->rank($reputation, $points);
        $owned = $this->ownedCounts($user);

        $rows = ReputationTrophyExchange::query()
            ->with(['shareItem', 'rewardItem'])
            ->where('structure_id', $structure->id)
            ->orderBy('sort_order')
            ->get();

        $nextTier = $reputation->tiers->where('min_points', '>', $points)->sortBy('min_points')->first();

        return ['page' => new TrophyExchangePageDTO(
            structureId: (int) $structure->id,
            reputationName: (string) $reputation->name,
            points: $points,
            rank: $rank,
            bonusPercent: $rank * self::BONUS_PERCENT_PER_RANK,
            nextRankPoints: $nextTier?->min_points === null ? null : (int) $nextTier->min_points,
            rewardName: (string) ($rows->first()?->rewardItem?->name ?? ''),
            rewardShareItemId: (int) ($rows->first()?->reward_share_item_id ?? 0),
            rewardImage: (string) ($rows->first()?->rewardItem?->image ?? ''),
            items: $rows->map(fn (ReputationTrophyExchange $row): array => [
                'shareItemId' => (int) $row->share_item_id,
                'name' => (string) $row->shareItem->name,
                'image' => (string) $row->shareItem->image,
                'owned' => $owned[(int) $row->share_item_id] ?? 0,
                'amount' => $this->amount((int) $row->base_amount, 1, $rank),
            ])->all(),
        )];
    }

    public function perform(User $user, Structure $structure, array $input): ReputationExchangeResultDTO
    {
        $shareItemId = (int) ($input['share_item_id'] ?? 0);
        $count = (int) ($input['count'] ?? 1);

        try {
            if ($count <= 0) {
                throw new DomainException('Неверное количество для обмена.');
            }

            $row = ReputationTrophyExchange::query()
                ->with(['shareItem', 'rewardItem'])
                ->where('structure_id', $structure->id)
                ->where('share_item_id', $shareItemId)
                ->first();
            if ($row === null) {
                throw new DomainException('Этот трофей здесь не принимают.');
            }

            $reputation = $this->reputation($structure);
            $rank = $this->rank($reputation, (int) $this->reputationService->getOrCreate($user->player, $reputation)->points);
            $amount = $this->amount((int) $row->base_amount, $count, $rank);

            DB::transaction(function () use ($user, $shareItemId, $count, $row, $amount): void {
                $stack = Backpack::query()->select('backpacks.*')
                    ->join('items', 'backpacks.item_id', '=', 'items.id')
                    ->where('backpacks.user_id', $user->id)
                    ->where('backpacks.equipped', 0)
                    ->where('items.share_item_id', $shareItemId)
                    ->lockForUpdate()
                    ->first();
                if ($stack === null || (int) $stack->count < $count) {
                    throw new DomainException('У вас недостаточно этого трофея.');
                }

                if ((int) $stack->count <= $count) {
                    Item::whereKey($stack->item_id)->delete();
                    $stack->delete();
                } else {
                    $stack->decrement('count', $count);
                }

                $this->backpackService->addItemByShareItem($user, $row->rewardItem, $amount);
            });
        } catch (DomainException $e) {
            return new ReputationExchangeResultDTO(false, $e->getMessage());
        }

        $this->chatService->sendQuestToUser($user, new LocalizedChatMessage('chat.trophy_exchange', [
            'count' => $count, 'item' => $row->shareItem->name,
            'amount' => $amount, 'reward' => $row->rewardItem->name,
        ]));

        return new ReputationExchangeResultDTO(true, 'Трофеи приняты.', [
            'name' => (string) $row->rewardItem->name,
            'image' => (string) $row->rewardItem->image,
            'amount' => $amount,
        ]);
    }

    public function viewName(): string
    {
        return 'reputation_exchange::trophy';
    }

    private function amount(int $base, int $count, int $rank): int
    {
        return intdiv($base * $count * (100 + $rank * self::BONUS_PERCENT_PER_RANK), 100);
    }

    /** Сколько порогов репутации (кроме нулевого) уже пройдено. */
    private function rank(Reputation $reputation, int $points): int
    {
        return $reputation->tiers->where('min_points', '>', 0)->where('min_points', '<=', $points)->count();
    }

    private function reputation(Structure $structure): Reputation
    {
        return Reputation::with('tiers')->where('npc_id', $structure->npc_id)->firstOrFail();
    }

    /** @return array<int, int> */
    private function ownedCounts(User $user): array
    {
        return Backpack::query()->select('backpacks.*')
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->with('item')
            ->get()
            ->mapWithKeys(static fn (Backpack $b): array => [(int) $b->item->share_item_id => (int) $b->count])
            ->all();
    }
}
