<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Domain\Enums\ItemActionType;
use App\Modules\Item\Domain\Services\ItemActionLogger;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\PlayerTrade\Infrastructure\Persistence\Models\PlayerTradeSession;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\User\Domain\Services\WalletBalanceLimits;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

/** Исполнение сделки между игроками: монеты и предметы переходят из рук в руки. */
final class PlayerTradeSettlement
{
    public function __construct(private readonly ItemActionLogger $itemActionLogger) {}

    /**
     * Завершает подтверждённую обеими сторонами сделку: проверяет кошельки и состав, переводит монеты нетто,
     * переносит предметы (со слиянием стопок) и пишет передачу в лог предметов. Вызывается под блокировкой сделки
     * и обоих участников; при любом расхождении бросает исключение — транзакция вызывающего откатывается целиком.
     *
     * @param  Collection<int, User>  $users  участники по id, заблокированные FOR UPDATE
     */
    public function settle(PlayerTradeSession $trade, Collection $users): void
    {
        $initiator = $users->get((int) $trade->initiator_user_id);
        $target = $users->get((int) $trade->target_user_id);
        if (! $initiator || ! $target) {
            throw new RuntimeException(__('Один из участников сделки больше недоступен.'));
        }

        $offers = [
            (int) $initiator->id => $trade->initiator_offer ?? ['items' => [], 'money' => 0],
            (int) $target->id => $trade->target_offer ?? ['items' => [], 'money' => 0],
        ];
        $balances = [];
        foreach ($offers as $ownerId => $offer) {
            $outgoing = (int) ($offer['money'] ?? 0);
            $receiverId = $ownerId === (int) $initiator->id ? (int) $target->id : (int) $initiator->id;
            $incoming = (int) ($offers[$receiverId]['money'] ?? 0);
            $current = (int) $users->get($ownerId)->money;
            if ($outgoing < 0 || $outgoing > $current) {
                throw new RuntimeException(__('Монет в кошельке стало недостаточно; сделка не завершена.'));
            }
            if ($incoming < 0 || $incoming > WalletBalanceLimits::MAX_BALANCE || $current > WalletBalanceLimits::MAX_BALANCE) {
                throw new RuntimeException(__('commerce.wallet_limit'));
            }
            $balance = $current - $outgoing + $incoming;
            if ($balance < 0 || $balance > WalletBalanceLimits::MAX_BALANCE) {
                throw new RuntimeException(__('commerce.wallet_limit'));
            }
            $balances[$ownerId] = $balance;
        }

        $transferRows = [];
        $tradeLog = [];
        foreach ($offers as $ownerId => $offer) {
            $receiverId = $ownerId === (int) $initiator->id ? (int) $target->id : (int) $initiator->id;
            foreach (($offer['items'] ?? []) as $backpackId => $count) {
                $row = Backpack::query()->with('item.itemInfo')->whereKey((int) $backpackId)
                    ->where('user_id', $ownerId)->where('equipped', false)->lockForUpdate()->first();
                if (! $row || ! $row->item?->itemInfo->is_give || (int) $count < 1 || (int) $count > (int) $row->count
                    || (! $row->item->itemInfo->is_stackable && (int) $count !== (int) $row->count)
                    || ($row->item->expires_at && $row->item->expires_at->isPast())) {
                    throw new RuntimeException(__('Состав сделки изменился: предмет больше нельзя передать.'));
                }
                $transferRows[] = [$row, $receiverId, (int) $count, (int) $row->count];
                // Снимок до переноса: слияние со стопкой получателя удаляет исходный предмет.
                $tradeLog[] = [$ownerId, $receiverId, $row->item->itemInfo, (int) $row->item->upgrade_lvl, (int) $count];
            }
        }

        // Settle net amounts: equal offers must not overflow an intermediate wallet balance.
        foreach ($balances as $ownerId => $balance) {
            $difference = $balance - (int) $users->get($ownerId)->money;
            $changed = match (true) {
                $difference > 0 => User::whereKey($ownerId)->where('money', '<=', WalletBalanceLimits::MAX_BALANCE - $difference)->increment('money', $difference),
                $difference < 0 => User::whereKey($ownerId)->where('money', '>=', -$difference)->decrement('money', -$difference),
                default => 1,
            };
            if ($changed !== 1) {
                throw new RuntimeException(__('Монет в кошельке стало недостаточно; сделка не завершена.'));
            }
        }

        foreach ($transferRows as [$row, $receiverId, $count, $originalCount]) {
            // Стакающийся предмет сливаем с такой же стопкой получателя, а не кладём второй ячейкой.
            $existing = $this->findMergeTarget($row, $receiverId);
            if ($existing !== null) {
                $existing->increment('count', $count);
                if ($count === $originalCount) {
                    $item = $row->item;
                    $row->delete();
                    if ($item !== null && ! Backpack::query()->where('item_id', $item->id)->exists()) {
                        $item->delete();
                    }
                } else {
                    $row->decrement('count', $count);
                }

                continue;
            }

            if ($count === $originalCount) {
                $row->update(['user_id' => $receiverId]);

                continue;
            }

            $row->decrement('count', $count);
            $copy = Item::create(['share_item_id' => $row->item->share_item_id]);
            $copy->count_use = $row->item->count_use;
            $copy->expires_at = $row->item->expires_at;
            $copy->save();

            $newBackpackRow = new Backpack;
            $newBackpackRow->user_id = $receiverId;
            $newBackpackRow->item_id = $copy->id;
            $newBackpackRow->count = $count;
            $newBackpackRow->equipped = false;
            $newBackpackRow->sort_order = 0;
            $newBackpackRow->save();
        }

        $trade->update(['status' => PlayerTradeSession::COMPLETED, 'completed_at' => now()]);

        foreach ($tradeLog as [$ownerId, $receiverId, $shareItem, $upgradeLvl, $count]) {
            $this->itemActionLogger->log(
                user: $users->get($ownerId),
                shareItem: $shareItem,
                upgradeLvl: $upgradeLvl,
                action: ItemActionType::TRADE,
                count: $count,
                targetUser: $users->get($receiverId),
                tradeSessionId: (int) $trade->id,
            );
        }
    }

    /** Такая же не надетая стопка получателя (тот же предмет и срок годности), если предмет стакается. */
    private function findMergeTarget(Backpack $row, int $receiverId): ?Backpack
    {
        $info = $row->item?->itemInfo;
        if ($info === null || ! $info->is_stackable || $info->type === ShareItemType::TREASURE_MAP) {
            return null;
        }

        return Backpack::query()
            ->where('user_id', $receiverId)
            ->where('equipped', false)
            ->where('id', '!=', $row->id)
            ->whereHas('item', function ($query) use ($row): void {
                $query->where('share_item_id', $row->item->share_item_id)
                    ->when(
                        $row->item->expires_at === null,
                        fn ($q) => $q->whereNull('expires_at'),
                        fn ($q) => $q->where('expires_at', $row->item->expires_at),
                    );
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->first();
    }
}
