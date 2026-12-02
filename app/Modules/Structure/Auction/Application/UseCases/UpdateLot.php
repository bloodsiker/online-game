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

final readonly class UpdateLot
{
    public function __construct(private AuctionFeeCalculator $fees, private PremiumBonusService $premium) {}

    public function execute(User $user, Structure $structure, int $lotId, int $count, int $price, bool $anonymous): AuctionResultDTO
    {
        abort_unless($structure->isAuction() && $structure->is_active, 404);

        return DB::transaction(function () use ($user, $structure, $lotId, $count, $price, $anonymous) {
            $owner = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $owner->location_id === (int) $structure->location_id, 403);
            $lot = Auction::whereKey($lotId)->where('user_id', $owner->id)->where('structure_id', $structure->id)->lockForUpdate()->firstOrFail();
            if ($count < 1 || $count > $lot->count || $price < 1) {
                return new AuctionResultDTO(false, 'Неверное количество или цена.');
            }
            if ($anonymous && $this->premium->value($owner->id, PremiumBonus::ANONYMOUS_AUCTION) <= 0) {
                return new AuctionResultDTO(false, __('premium.anonymous_unavailable'));
            }
            if ($count === (int) $lot->count && $price === (int) $lot->price && $anonymous === (bool) $lot->is_anonymous) {
                return new AuctionResultDTO(true, 'Лот обновлён.');
            }
            $fee = $this->fees->calculate($price);
            if ($owner->money < $fee) {
                return new AuctionResultDTO(false, 'Не достаточно монет что бы оплатить налог.');
            }
            if ($count < $lot->count) {
                $returned = ItemStackSplitter::copy($lot->item);
                Backpack::create(['user_id' => $owner->id, 'item_id' => $returned->id, 'count' => $lot->count - $count]);
            }
            $lot->update(['count' => $count, 'price' => $price, 'is_anonymous' => $anonymous]);
            $owner->decrement('money', $fee);

            return new AuctionResultDTO(true, 'Лот обновлён.');
        }, attempts: 3);
    }
}
