<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Domain\Services\ItemStackSplitter;
use App\Modules\Structure\Auction\Application\DTOs\AuctionResultDTO;
use App\Modules\Structure\Auction\Domain\Models\AuctionClaim;
use App\Modules\Structure\Auction\Domain\Models\AuctionHistory;
use App\Modules\Structure\Auction\Domain\Models\AuctionOrder;
use App\Modules\Structure\Auction\Domain\Services\AuctionFeeCalculator;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class FulfillOrder
{
    public function __construct(
        private readonly AuctionFeeCalculator $feeCalculator,
    ) {}

    public function execute(User $user, Structure $auction, int $orderId, int $count): AuctionResultDTO
    {
        if ($auction->location_id !== $user->location_id) {
            return new AuctionResultDTO(false, 'Вы не находитесь рядом с Биржей.');
        }

        if ($count < 1) {
            return new AuctionResultDTO(false, 'Некорректное количество предметов.');
        }

        $ownerId = AuctionOrder::whereKey($orderId)
            ->where('structure_id', $auction->id)
            ->value('user_id');
        $participantIds = collect([$user->id, $ownerId])->filter()->unique()->sort();

        $result = ['ok' => true, 'message' => ''];

        DB::transaction(function () use ($user, $auction, $orderId, $count, $ownerId, $participantIds, &$result) {
            $participants = $participantIds->mapWithKeys(
                fn ($id): array => [$id => User::without('player')->lockForUpdate()->findOrFail($id)],
            );
            $freshSeller = $participants->get($user->id);
            if ($freshSeller->location_id !== $auction->location_id) {
                $result = ['ok' => false, 'message' => 'Вы не находитесь рядом с Биржей.'];

                return;
            }

            $order = AuctionOrder::where('id', $orderId)
                ->where('structure_id', $auction->id)
                ->where('user_id', $ownerId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof AuctionOrder) {
                $result = ['ok' => false, 'message' => 'Заявка не найдена или уже выполнена.'];

                return;
            }

            if ($order->user_id === $user->id) {
                $result = ['ok' => false, 'message' => 'Нельзя выполнить собственную заявку.'];

                return;
            }

            if (! $order->shareItem->is_auction_sellable) {
                $result = ['ok' => false, 'message' => 'Этот предмет больше нельзя продавать через аукцион.'];

                return;
            }

            $slotItem = Backpack::select('backpacks.*')
                ->join('items', 'backpacks.item_id', '=', 'items.id')
                ->where('backpacks.user_id', $user->id)
                ->where('items.share_item_id', $order->share_item_id)
                ->where('backpacks.equipped', 0)
                ->orderBy('backpacks.id')
                ->lockForUpdate()
                ->with('item')
                ->first();

            if (! $slotItem instanceof Backpack) {
                $result = ['ok' => false, 'message' => 'У вас нет этого предмета в сумке.'];

                return;
            }

            $sellCount = min($count, $order->count, $slotItem->count);
            $totalPayment = $sellCount * $order->price;
            $fee = $this->feeCalculator->calculate($totalPayment);

            if ($freshSeller->money < $fee) {
                $result = ['ok' => false, 'message' => sprintf('Недостаточно монет для оплаты налога (%d монет).', $fee)];

                return;
            }

            $claimItem = $slotItem->item;
            if ($sellCount === (int) $slotItem->count) {
                $slotItem->delete();
            } else {
                $slotItem->decrement('count', $sellCount);
                $claimItem = ItemStackSplitter::copy($claimItem);
            }

            $freshSeller->increment('money', $totalPayment - $fee);

            AuctionClaim::create([
                'user_id' => $order->user_id,
                'structure_id' => $auction->id,
                'item_id' => $claimItem->id,
                'count' => $sellCount,
            ]);

            $order->count -= $sellCount;
            $order->count <= 0 ? $order->delete() : $order->save();

            AuctionHistory::create([
                'buy_user_id' => $order->user_id,
                'sell_user_id' => $user->id,
                'structure_id' => $auction->id,
                'item_id' => $claimItem->id,
                'count' => $sellCount,
                'price' => $totalPayment,
            ]);

            $result = ['ok' => true, 'message' => sprintf(
                'Продано «%s» %d шт. Получено %d монет (налог %d)',
                $order->shareItem->name, $sellCount, $totalPayment - $fee, $fee,
            )];
        }, attempts: 3);

        return new AuctionResultDTO($result['ok'], $result['message']);
    }
}
