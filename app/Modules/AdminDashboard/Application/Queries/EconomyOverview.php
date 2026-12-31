<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\DTOs\DashboardAuction;
use App\Modules\AdminDashboard\Application\DTOs\DashboardTile;
use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Блок 4 дашборда: экономика — деньги в игре, магазины, банк и аукцион. */
final class EconomyOverview
{
    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format)
    {
        $this->now = CarbonImmutable::now();
    }

    /**
     * @return Collection<int, DashboardTile>
     */
    public function economyTiles(): Collection
    {
        $dayAgo = $this->now->subDay();

        $goldInGame = (int) DB::table('users')->sum('money') + (int) DB::table('users')->sum('bank_balance');
        $diamondsInGame = (int) DB::table('users')->sum('diamond');

        $shopSpent = (int) DB::table('shop_purchase_logs')->where('created_at', '>=', $dayAgo)->sum('total_price');
        $shopDiamonds = (int) DB::table('shop_purchase_logs')->where('created_at', '>=', $dayAgo)->sum('total_diamond');
        $soldItems = (int) DB::table('item_action_logs')->where('created_at', '>=', $dayAgo)->where('action', 'sell')->sum('money');

        $bank = DB::table('bank_logs')
            ->where('created_at', '>=', $dayAgo)
            ->selectRaw('action, SUM(amount) as total')
            ->groupBy('action')
            ->pluck('total', 'action');

        return collect([
            new DashboardTile(
                label: 'Золото у игроков',
                value: $this->format->number(value: $goldInGame),
                icon: 'bx-coin-stack',
                hint: 'на руках + в банке · кристаллов: '.$this->format->number(value: $diamondsInGame),
                tone: 'gold',
            ),
            new DashboardTile(
                label: 'Ушло в магазины (24ч)',
                value: $this->format->number(value: $shopSpent),
                icon: 'bx-cart',
                hint: 'кристаллов: '.$this->format->number(value: $shopDiamonds),
                url: $this->format->routeOrNull(name: 'admin.purchase_logs.index'),
                tone: 'danger',
            ),
            new DashboardTile(
                label: 'Пришло от продажи вещей (24ч)',
                value: $this->format->number(value: $soldItems),
                icon: 'bx-money',
                hint: 'продажа предметов в магазин',
                url: $this->format->routeOrNull(name: 'admin.item_logs'),
                tone: 'success',
            ),
            new DashboardTile(
                label: 'Банк (24ч)',
                value: '+'.$this->format->number(value: (int) ($bank['deposit'] ?? 0)),
                icon: 'bx-building-house',
                hint: 'снято: '.$this->format->number(value: (int) ($bank['withdraw'] ?? 0)),
            ),
        ]);
    }

    /**
     * @return Collection<int, array{name: string, quantity: int, gold: int, diamonds: int}>
     */
    public function topShopItems(): Collection
    {
        return DB::table('shop_purchase_logs')
            ->where('created_at', '>=', $this->now->subDays(7))
            ->select('item_name')
            ->selectRaw('SUM(quantity) as quantity, SUM(total_price) as gold, SUM(total_diamond) as diamonds')
            ->groupBy('item_name')
            ->orderByDesc('quantity')
            ->limit(6)
            ->get()
            ->map(fn (object $row): array => [
                'name' => (string) $row->item_name,
                'quantity' => (int) $row->quantity,
                'gold' => (int) $row->gold,
                'diamonds' => (int) $row->diamonds,
            ]);
    }

    public function auction(): DashboardAuction
    {
        $weekAgo = $this->now->subDays(7);

        $topDeals = DB::table('auction_histories')
            ->leftJoin('items', 'items.id', '=', 'auction_histories.item_id')
            ->leftJoin('share_items', 'share_items.id', '=', 'items.share_item_id')
            ->where('auction_histories.created_at', '>=', $weekAgo)
            ->orderByDesc('auction_histories.price')
            ->limit(3)
            ->get(['share_items.name', 'share_items.name_legacy', 'auction_histories.count', 'auction_histories.price', 'auction_histories.created_at'])
            ->map(fn (object $row): array => [
                'item' => $this->format->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Предмет'),
                'count' => (int) $row->count,
                'price' => (int) $row->price,
                'ago' => $this->format->ago(value: $row->created_at),
            ]);

        return new DashboardAuction(
            activeLots: DB::table('auctions')->count(),
            turnover: (int) DB::table('auction_histories')->where('created_at', '>=', $weekAgo)->sum('price'),
            deals: DB::table('auction_histories')->where('created_at', '>=', $weekAgo)->count(),
            topDeals: $topDeals,
        );
    }
}
