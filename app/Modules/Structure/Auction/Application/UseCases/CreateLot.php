<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Domain\Services\ItemStackSplitter;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Structure\Auction\Application\DTOs\AuctionResultDTO;
use App\Modules\Structure\Auction\Domain\Models\Auction;
use App\Modules\Structure\Auction\Domain\Services\AuctionFeeCalculator;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class CreateLot
{
    public function __construct(
        private readonly AuctionFeeCalculator $feeCalculator,
        private readonly PremiumBonusService $premiumBonuses,
    ) {}

    public function execute(
        User $user,
        Structure $auction,
        int $itemId,
        int $amount,
        int $price,
        bool $isAnonymous,
    ): AuctionResultDTO {
        if ($auction->location_id !== $user->location_id) {
            return new AuctionResultDTO(false, 'Вы не находитесь рядом с Комиссионным магазином!');
        }

        $fee = $this->feeCalculator->calculate($price);
        if ($user->money < $fee) {
            return new AuctionResultDTO(false, 'Не достаточно монет что бы оплатить налог.');
        }

        $result = ['ok' => true, 'message' => ''];

        DB::transaction(function () use ($user, $auction, $itemId, $amount, $price, $fee, $isAnonymous, &$result) {
            $freshUser = User::without('player')->lockForUpdate()->findOrFail($user->id);
            if ($freshUser->location_id !== $auction->location_id) {
                $result = ['ok' => false, 'message' => 'Вы не находитесь рядом с Комиссионным магазином!'];

                return;
            }

            if ($isAnonymous && $this->premiumBonuses
                ->value($user->id, PremiumBonus::ANONYMOUS_AUCTION) <= 0) {
                $result = ['ok' => false, 'message' => __('premium.anonymous_unavailable')];

                return;
            }
            if ($freshUser->money < $fee) {
                $result = ['ok' => false, 'message' => 'Не достаточно монет что бы оплатить налог.'];

                return;
            }

            $slotItem = Backpack::where('item_id', $itemId)
                ->where('user_id', $user->id)
                ->where('equipped', 0)
                ->lockForUpdate()
                ->with('item.itemInfo')
                ->first();

            if (! $slotItem instanceof Backpack) {
                $result = ['ok' => false, 'message' => 'Не найдено предмета в сумке.'];

                return;
            }

            if (! $slotItem->item->itemInfo->is_auction_sellable) {
                $result = ['ok' => false, 'message' => 'Этот предмет нельзя выставить на аукцион.'];

                return;
            }

            $qty = min($amount, $slotItem->count);

            $lotItem = $slotItem->item;
            if ($qty < (int) $slotItem->count) {
                $lotItem = ItemStackSplitter::copy($lotItem);
            }

            Auction::create([
                'user_id' => $user->id,
                'structure_id' => $auction->id,
                'item_id' => $lotItem->id,
                'count' => $qty,
                'is_anonymous' => $isAnonymous,
                'price' => $price,
            ]);

            if ($slotItem->count <= $qty) {
                $slotItem->delete();
            } else {
                $slotItem->decrement('count', $qty);
            }

            $freshUser->decrement('money', $fee);

            $result = ['ok' => true, 'message' => sprintf('%s выставлен на продажу', $slotItem->item->itemInfo->name)];
        }, attempts: 3);

        return new AuctionResultDTO($result['ok'], $result['message']);
    }
}
