<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Application\UseCases;

use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Auction\Application\DTOs\AuctionResultDTO;
use App\Modules\Structure\Auction\Domain\Models\AuctionOrder;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(
        private readonly PremiumBonusService $premiumBonuses,
    ) {}

    public function execute(
        User $user,
        Structure $auction,
        int $shareItemId,
        int $count,
        int $price,
        bool $isAnonymous,
    ): AuctionResultDTO {
        if ($auction->location_id !== $user->location_id) {
            return new AuctionResultDTO(false, 'Вы не находитесь рядом с Биржей.');
        }

        $shareItem = ShareItem::where('id', $shareItemId)->where('is_auction_sellable', 1)->first();
        if (! $shareItem) {
            return new AuctionResultDTO(false, 'Предмет не найден.');
        }

        $totalCost = 100 + ($count * $price);
        $result = ['ok' => true, 'message' => ''];

        DB::transaction(function () use ($user, $auction, $shareItem, $count, $price, $totalCost, $isAnonymous, &$result) {
            $freshUser = User::without('player')->lockForUpdate()->find($user->id);
            if ($freshUser->location_id !== $auction->location_id) {
                $result = ['ok' => false, 'message' => 'Вы не находитесь рядом с Биржей.'];

                return;
            }

            if ($isAnonymous && $this->premiumBonuses
                ->value($user->id, PremiumBonus::ANONYMOUS_EXCHANGE) <= 0) {
                $result = ['ok' => false, 'message' => __('premium.anonymous_unavailable')];

                return;
            }

            if ($freshUser->money < $totalCost) {
                $result = ['ok' => false, 'message' => sprintf(
                    'Недостаточно монет. Нужно %d (100 комиссия + %d эскроу).',
                    $totalCost,
                    $count * $price,
                )];

                return;
            }

            $freshUser->decrement('money', $totalCost);

            AuctionOrder::create([
                'user_id' => $user->id,
                'structure_id' => $auction->id,
                'share_item_id' => $shareItem->id,
                'count' => $count,
                'price' => $price,
                'is_anonymous' => $isAnonymous,
            ]);

            $result = ['ok' => true, 'message' => sprintf(
                'Заявка на покупку «%s» (%d шт. по %d) создана',
                $shareItem->name, $count, $price,
            )];
        }, attempts: 3);

        return new AuctionResultDTO($result['ok'], $result['message']);
    }
}
