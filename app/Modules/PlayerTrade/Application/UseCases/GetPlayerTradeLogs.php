<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Application\UseCases;

use App\Modules\Item\Domain\Enums\ItemActionType;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemActionLog;
use App\Modules\PlayerTrade\Application\DTOs\PlayerTradeLogFilters;
use App\Modules\PlayerTrade\Application\DTOs\PlayerTradeSideLog;
use App\Modules\PlayerTrade\Infrastructure\Persistence\Models\PlayerTradeSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class GetPlayerTradeLogs
{
    /** @return LengthAwarePaginator<int, PlayerTradeSession> */
    public function execute(PlayerTradeLogFilters $filters): LengthAwarePaginator
    {
        return PlayerTradeSession::query()
            ->with(['initiator' => fn ($query) => $query->without('player'), 'target' => fn ($query) => $query->without('player')])
            ->when($filters->tradeId !== null, fn (Builder $query) => $query->whereKey($filters->tradeId))
            ->when($filters->tradeId === null && $filters->status !== 'all', fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->user !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereHas('initiator', fn (Builder $u) => $u->where('name', 'like', '%'.$filters->user.'%'))
                ->orWhereHas('target', fn (Builder $u) => $u->where('name', 'like', '%'.$filters->user.'%'))))
            ->when($filters->item !== '', fn (Builder $query) => $query->whereIn('id', ItemActionLog::query()
                ->select('player_trade_session_id')
                ->where('action', ItemActionType::TRADE)
                ->where('item_name', 'like', '%'.$filters->item.'%')))
            ->orderByDesc('id')
            ->paginate(perPage: 30)
            ->withQueryString();
    }

    /**
     * Обе стороны каждой сделки страницы: [session_id => [initiator, target]].
     *
     * @param  LengthAwarePaginator<int, PlayerTradeSession>  $trades
     * @return Collection<int, list<PlayerTradeSideLog>>
     */
    public function sides(LengthAwarePaginator $trades): Collection
    {
        $logs = ItemActionLog::query()
            ->where('action', ItemActionType::TRADE)
            ->whereIn('player_trade_session_id', collect($trades->items())->pluck('id'))
            ->with('shareItem:id,rarity')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (ItemActionLog $log): string => $log->player_trade_session_id.':'.$log->user_id);

        return collect($trades->items())->mapWithKeys(fn (PlayerTradeSession $trade): array => [
            $trade->id => [
                $this->side(trade: $trade, offer: $trade->initiator_offer, giverIsInitiator: true, logs: $logs),
                $this->side(trade: $trade, offer: $trade->target_offer, giverIsInitiator: false, logs: $logs),
            ],
        ]);
    }

    /**
     * @param  array{items?: array<int|string, int>, money?: int}|null  $offer
     * @param  Collection<string, Collection<int, ItemActionLog>>  $logs
     */
    private function side(PlayerTradeSession $trade, ?array $offer, bool $giverIsInitiator, Collection $logs): PlayerTradeSideLog
    {
        $giver = $giverIsInitiator ? $trade->initiator : $trade->target;
        $items = $logs->get($trade->id.':'.($giverIsInitiator ? $trade->initiator_user_id : $trade->target_user_id), collect());
        $offered = count($offer['items'] ?? []);
        $completed = $trade->status === PlayerTradeSession::COMPLETED;

        return new PlayerTradeSideLog(
            giver: $giver,
            receiver: $giverIsInitiator ? $trade->target : $trade->initiator,
            items: $items,
            money: (int) ($offer['money'] ?? 0),
            // Для незавершённых сделок лога нет вовсе — это не потеря, а просто непереданное предложение.
            lostItems: $completed ? max(0, $offered - $items->count()) : 0,
        );
    }
}
