<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\DTOs\DashboardTile;
use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Блок 1 дашборда: плитки онлайна, регистраций, платежей, премиума и боёв. */
final class OverviewTiles
{
    private const ONLINE_WINDOW_MINUTES = 5;

    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format)
    {
        $this->now = CarbonImmutable::now();
    }

    /**
     * @return Collection<int, DashboardTile>
     */
    public function tiles(): Collection
    {
        $today = $this->now->startOfDay();
        $weekAgo = $this->now->subDays(7);

        $onlineNow = DB::table('users')->where('last_online_at', '>=', $this->now->subMinutes(self::ONLINE_WINDOW_MINUTES))->count();
        $online24h = DB::table('users')->where('last_online_at', '>=', $this->now->subDay())->count();

        $registeredToday = DB::table('users')->where('created_at', '>=', $today)->count();
        $registeredWeek = DB::table('users')->where('created_at', '>=', $weekAgo)->count();
        $referredWeek = DB::table('referrals')->where('created_at', '>=', $weekAgo)->count();

        $paidToday = $this->paidSum(from: $today);
        $paidMonth = $this->paidSum(from: $this->now->startOfMonth());
        $pendingPayments = DB::table('payment_orders')->where('status', 'pending')->count();

        $premiumActive = DB::table('premium_periods')
            ->where('started_at', '<=', $this->now)
            ->where('expires_at', '>', $this->now)
            ->distinct()
            ->count('user_id');

        $battles24h = DB::table('battles')->where('created_at', '>=', $this->now->subDay())->count();
        $deaths24h = DB::table('battle_details')
            ->join('battles', 'battles.id', '=', 'battle_details.battle_id')
            ->where('battles.created_at', '>=', $this->now->subDay())
            ->whereNotNull('battle_details.user_id')
            ->where('battle_details.status', 0)
            ->count();

        return collect([
            new DashboardTile(
                label: 'Онлайн сейчас',
                value: $this->format->number(value: $onlineNow),
                icon: 'bx-pulse',
                hint: 'за сутки: '.$this->format->number(value: $online24h),
                tone: 'success',
            ),
            new DashboardTile(
                label: 'Регистрации сегодня',
                value: $this->format->number(value: $registeredToday),
                icon: 'bx-user-plus',
                hint: 'за 7 дней: '.$this->format->number(value: $registeredWeek).' · по рефералке: '.$this->format->number(value: $referredWeek),
                url: $this->format->routeOrNull(name: 'admin.referral.stats'),
            ),
            new DashboardTile(
                label: 'Платежи сегодня',
                value: $paidToday,
                icon: 'bx-wallet',
                hint: 'за месяц: '.$paidMonth.($pendingPayments > 0 ? ' · ожидают: '.$pendingPayments : ''),
                url: $this->format->routeOrNull(name: 'admin.payment_orders.index'),
                tone: 'gold',
            ),
            new DashboardTile(
                label: 'Активный премиум',
                value: $this->format->number(value: $premiumActive),
                icon: 'bx-crown',
                hint: 'игроков с действующим периодом',
                url: $this->format->routeOrNull(name: 'admin.premium.index'),
                tone: 'violet',
            ),
            new DashboardTile(
                label: 'Бои за сутки',
                value: $this->format->number(value: $battles24h),
                icon: 'bx-shield-quarter',
                hint: 'гибелей игроков: '.$this->format->number(value: $deaths24h),
                tone: 'danger',
            ),
        ]);
    }

    private function paidSum(CarbonImmutable $from): string
    {
        $rows = DB::table('payment_orders')
            ->where('status', 'paid')
            ->where('paid_at', '>=', $from)
            ->selectRaw('currency, SUM(amount_minor) as total')
            ->groupBy('currency')
            ->get();

        if ($rows->isEmpty()) {
            return '0';
        }

        return $rows
            ->map(fn (object $row): string => $this->format->money(minor: (int) $row->total, currency: (string) $row->currency))
            ->implode(' + ');
    }
}
