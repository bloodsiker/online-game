<?php

declare(strict_types=1);

namespace App\Modules\Structure\Auction\Application\UseCases;

use App\Modules\Structure\Auction\Application\DTOs\AuctionResultDTO;
use App\Modules\Structure\Auction\Domain\Models\AuctionOrder;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function execute(User $user, Structure $auction, int $orderId): AuctionResultDTO
    {
        $result = ['ok' => true, 'message' => ''];

        DB::transaction(function () use ($user, $auction, $orderId, &$result) {
            $user = User::without('player')->lockForUpdate()->findOrFail($user->id);
            $order = AuctionOrder::where('id', $orderId)
                ->where('user_id', $user->id)
                ->where('structure_id', $auction->id)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof AuctionOrder) {
                $result = ['ok' => false, 'message' => 'Заявка не найдена.'];

                return;
            }

            $refund = $order->count * $order->price;
            $user->increment('money', $refund);
            $order->delete();

            $result = ['ok' => true, 'message' => sprintf('Заявка отменена. Возвращено %d монет', $refund)];
        }, attempts: 3);

        return new AuctionResultDTO($result['ok'], $result['message']);
    }
}
