<?php

declare(strict_types=1);

namespace App\Services\Admin\Dashboard;

use App\Modules\Weather\Domain\Enums\WeatherType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Сводка для дашборда админки. Читает таблицы разных модулей напрямую
 * (только чтение, агрегаты), чтобы не тянуть в core модели всех модулей.
 */
final class DashboardStatistics
{
    private const ONLINE_WINDOW_MINUTES = 5;

    private const PAYMENT_STUCK_MINUTES = 30;

    private const CHART_DAYS = 14;

    private const SUSPICIOUS_IP_ACCOUNTS = 3;

    private const RARE_RARITIES = ['epic', 'legendary', 'heroic'];

    private CarbonImmutable $now;

    public function __construct()
    {
        $this->now = CarbonImmutable::now();
    }

    // ------------------------------------------------------------------
    // 1. Плитки
    // ------------------------------------------------------------------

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
                value: $this->number(value: $onlineNow),
                icon: 'bx-pulse',
                hint: 'за сутки: '.$this->number(value: $online24h),
                tone: 'success',
            ),
            new DashboardTile(
                label: 'Регистрации сегодня',
                value: $this->number(value: $registeredToday),
                icon: 'bx-user-plus',
                hint: 'за 7 дней: '.$this->number(value: $registeredWeek).' · по рефералке: '.$this->number(value: $referredWeek),
                url: $this->routeOrNull(name: 'admin.referral.stats'),
            ),
            new DashboardTile(
                label: 'Платежи сегодня',
                value: $paidToday,
                icon: 'bx-wallet',
                hint: 'за месяц: '.$paidMonth.($pendingPayments > 0 ? ' · ожидают: '.$pendingPayments : ''),
                url: $this->routeOrNull(name: 'admin.payment_orders.index'),
                tone: 'gold',
            ),
            new DashboardTile(
                label: 'Активный премиум',
                value: $this->number(value: $premiumActive),
                icon: 'bx-crown',
                hint: 'игроков с действующим периодом',
                url: $this->routeOrNull(name: 'admin.premium.index'),
                tone: 'violet',
            ),
            new DashboardTile(
                label: 'Бои за сутки',
                value: $this->number(value: $battles24h),
                icon: 'bx-shield-quarter',
                hint: 'гибелей игроков: '.$this->number(value: $deaths24h),
                tone: 'danger',
            ),
        ]);
    }

    // ------------------------------------------------------------------
    // 2. Требует реакции
    // ------------------------------------------------------------------

    /**
     * @return Collection<int, DashboardAlert>
     */
    public function alerts(): Collection
    {
        return collect([
            $this->administrationLettersAlert(),
            $this->failedJobsAlert(),
            $this->stuckPaymentsAlert(),
            $this->suspiciousLoginsAlert(),
            $this->punishmentsAlert(),
        ]);
    }

    private function administrationLettersAlert(): DashboardAlert
    {
        $pending = DB::table('post_letters')
            ->leftJoin('users', 'users.id', '=', 'post_letters.sender_user_id')
            ->where('post_letters.is_to_administration', true)
            ->where('post_letters.administration_status', 'pending')
            ->orderByDesc('post_letters.created_at')
            ->get(['post_letters.subject', 'post_letters.created_at', 'users.name as sender']);

        return new DashboardAlert(
            title: 'Обращения к администрации',
            count: $pending->count(),
            icon: 'bx-support',
            level: $pending->isEmpty() ? 'ok' : 'warning',
            details: $pending->take(3)->map(fn (object $row): string => sprintf(
                '%s — «%s», %s',
                $row->sender ?? 'игрок',
                $row->subject !== null && $row->subject !== '' ? $row->subject : 'без темы',
                $this->ago(value: $row->created_at),
            ))->values(),
            url: $this->routeOrNull(name: 'admin.post.administration.index'),
            emptyText: 'Новых обращений нет',
        );
    }

    private function failedJobsAlert(): DashboardAlert
    {
        $failedJobs = DB::table('failed_jobs')->count();
        $lastFailedJob = DB::table('failed_jobs')->max('failed_at');

        $failedTasks = DB::table('scheduled_task_runs')
            ->where('status', 'failed')
            ->where('created_at', '>=', $this->now->subDays(7))
            ->orderByDesc('created_at')
            ->get(['task_key', 'error', 'created_at']);

        $details = collect();

        if ($failedJobs > 0) {
            $details->push(sprintf('Очередь: %d упавших задач, последняя %s', $failedJobs, $this->ago(value: $lastFailedJob)));
        }

        foreach ($failedTasks->take(3) as $task) {
            $details->push(sprintf(
                'Планировщик: %s — %s (%s)',
                $task->task_key,
                mb_strimwidth(trim((string) ($task->error ?? 'ошибка')), 0, 80, '…'),
                $this->ago(value: $task->created_at),
            ));
        }

        $count = $failedJobs + $failedTasks->count();

        return new DashboardAlert(
            title: 'Упавшие задачи',
            count: $count,
            icon: 'bx-error-circle',
            level: $count === 0 ? 'ok' : 'critical',
            details: $details,
            url: $this->routeOrNull(name: 'admin.scheduled_tasks.index'),
            emptyText: 'Очередь и планировщик работают без ошибок (7 дней)',
        );
    }

    private function stuckPaymentsAlert(): DashboardAlert
    {
        $stuck = DB::table('payment_orders')
            ->leftJoin('users', 'users.id', '=', 'payment_orders.user_id')
            ->where('payment_orders.status', 'pending')
            ->where('payment_orders.created_at', '<=', $this->now->subMinutes(self::PAYMENT_STUCK_MINUTES))
            ->orderBy('payment_orders.created_at')
            ->get(['payment_orders.amount_minor', 'payment_orders.currency', 'payment_orders.created_at', 'users.name']);

        return new DashboardAlert(
            title: 'Зависшие платежи',
            count: $stuck->count(),
            icon: 'bx-time',
            level: $stuck->isEmpty() ? 'ok' : 'warning',
            details: $stuck->take(3)->map(fn (object $row): string => sprintf(
                '%s — %s, создан %s',
                $row->name ?? 'игрок',
                $this->money(minor: (int) $row->amount_minor, currency: (string) $row->currency),
                $this->ago(value: $row->created_at),
            ))->values(),
            url: $this->routeOrNull(name: 'admin.payment_orders.index'),
            emptyText: sprintf('Нет ордеров в ожидании дольше %d минут', self::PAYMENT_STUCK_MINUTES),
        );
    }

    private function suspiciousLoginsAlert(): DashboardAlert
    {
        $ips = DB::table('login_histories')
            ->select('ip_address')
            ->selectRaw('COUNT(DISTINCT user_id) as accounts')
            ->where('created_at', '>=', $this->now->subDays(7))
            ->whereNotNull('ip_address')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(DISTINCT user_id) >= ?', [self::SUSPICIOUS_IP_ACCOUNTS])
            ->orderByDesc('accounts')
            ->get();

        $details = $ips->take(3)->map(function (object $row): string {
            $names = DB::table('login_histories')
                ->join('users', 'users.id', '=', 'login_histories.user_id')
                ->where('login_histories.ip_address', $row->ip_address)
                ->where('login_histories.created_at', '>=', $this->now->subDays(7))
                ->distinct()
                ->limit(5)
                ->pluck('users.name')
                ->implode(', ');

            return sprintf('%s — %d акк.: %s', $row->ip_address, $row->accounts, $names);
        })->values();

        return new DashboardAlert(
            title: 'Мультиаккаунты (один IP)',
            count: $ips->count(),
            icon: 'bx-shield-x',
            level: $ips->isEmpty() ? 'ok' : 'warning',
            details: $details,
            url: $this->routeOrNull(name: 'admin.login_history.index'),
            emptyText: sprintf('Нет IP с %d+ аккаунтами за 7 дней', self::SUSPICIOUS_IP_ACCOUNTS),
        );
    }

    private function punishmentsAlert(): DashboardAlert
    {
        $detentions = DB::table('player_detentions')
            ->whereNull('released_at')
            ->where('release_at', '>', $this->now)
            ->orderBy('release_at')
            ->get(['user_name', 'release_at', 'reason']);

        $mutes = DB::table('user_communication_mutes')
            ->join('users', 'users.id', '=', 'user_communication_mutes.user_id')
            ->whereNull('user_communication_mutes.revoked_at')
            ->where('user_communication_mutes.starts_at', '<=', $this->now)
            ->where(fn (Builder $query) => $query
                ->whereNull('user_communication_mutes.expires_at')
                ->orWhere('user_communication_mutes.expires_at', '>', $this->now))
            ->orderBy('user_communication_mutes.expires_at')
            ->get(['users.name', 'user_communication_mutes.expires_at']);

        $details = collect();

        foreach ($detentions->take(3) as $row) {
            $details->push(sprintf('Тюрьма: %s — до %s', $row->user_name ?? 'игрок', $this->dateTime(value: $row->release_at)));
        }

        foreach ($mutes->take(3) as $row) {
            $details->push(sprintf(
                'Мут: %s — %s',
                $row->name,
                $row->expires_at !== null ? 'до '.$this->dateTime(value: $row->expires_at) : 'бессрочно',
            ));
        }

        $count = $detentions->count() + $mutes->count();

        return new DashboardAlert(
            title: 'Наказания',
            count: $count,
            icon: 'bx-lock-alt',
            level: 'ok',
            details: $details,
            emptyText: 'Никто не сидит в тюрьме и не замьючен',
        );
    }

    // ------------------------------------------------------------------
    // 3. Живой мир
    // ------------------------------------------------------------------

    /**
     * @return Collection<int, array{title: string, progress: ?int, meta: string}>
     */
    public function activeWorldEvents(): Collection
    {
        return DB::table('world_event_runs')
            ->join('world_events', 'world_events.id', '=', 'world_event_runs.world_event_id')
            ->where('world_event_runs.status', 'active')
            ->orderBy('world_event_runs.ends_at')
            ->get([
                'world_events.title', 'world_events.title_legacy', 'world_events.global_limit',
                'world_event_runs.collected_count', 'world_event_runs.ends_at',
            ])
            ->map(fn (object $row): array => [
                'title' => $this->translated(json: $row->title, legacy: $row->title_legacy, fallback: 'Событие'),
                'progress' => (int) $row->global_limit > 0
                    ? (int) min(100, round($row->collected_count / $row->global_limit * 100))
                    : null,
                'meta' => sprintf(
                    'собрано %s%s · до %s',
                    $this->number(value: (int) $row->collected_count),
                    (int) $row->global_limit > 0 ? ' из '.$this->number(value: (int) $row->global_limit) : '',
                    $this->dateTime(value: $row->ends_at),
                ),
            ]);
    }

    public function festival(): ?DashboardFestival
    {
        $festival = DB::table('festivals')->where('status', '!=', 'finished')->orderByDesc('starts_at')->first()
            ?? DB::table('festivals')->orderByDesc('starts_at')->first();

        if ($festival === null) {
            return null;
        }

        $sides = DB::table('festival_participants')
            ->where('festival_id', $festival->id)
            ->selectRaw('side, COALESCE(SUM(points), 0) as points, COUNT(*) as players')
            ->groupBy('side')
            ->get()
            ->keyBy('side');

        $top = fn (string $side): Collection => DB::table('festival_participants')
            ->join('users', 'users.id', '=', 'festival_participants.user_id')
            ->where('festival_participants.festival_id', $festival->id)
            ->where('festival_participants.side', $side)
            ->where('festival_participants.points', '>', 0)
            ->orderByDesc('festival_participants.points')
            ->limit(3)
            ->get(['users.name', 'festival_participants.points'])
            ->map(fn (object $row): array => ['name' => (string) $row->name, 'points' => (int) $row->points]);

        $isActive = $festival->status !== 'finished';
        $deadline = match ($festival->status) {
            'collection' => 'сбор до '.$this->dateTime(value: $festival->collection_ends_at),
            'rewards' => 'награды до '.$this->dateTime(value: $festival->ends_at),
            default => 'завершён '.$this->dateTime(value: $festival->ends_at),
        };

        return new DashboardFestival(
            id: (int) $festival->id,
            stage: match ($festival->status) {
                'collection' => 'Сбор очков',
                'rewards' => 'Выдача наград',
                'finished' => 'Завершён',
                default => (string) $festival->status,
            },
            isActive: $isActive,
            deadline: $deadline,
            lightPoints: (int) ($sides['light']->points ?? 0),
            darkPoints: (int) ($sides['dark']->points ?? 0),
            lightPlayers: (int) ($sides['light']->players ?? 0),
            darkPlayers: (int) ($sides['dark']->players ?? 0),
            topLight: $top('light'),
            topDark: $top('dark'),
            winner: match ($festival->winner_side) {
                'light' => 'Свет',
                'dark' => 'Тьма',
                default => $festival->outcome === 'draw' ? 'ничья' : null,
            },
        );
    }

    /**
     * @return Collection<int, array{title: string, meta: string}>
     */
    public function holidayCampaigns(): Collection
    {
        $items = collect();

        DB::table('holiday_gift_campaigns')
            ->where('enabled', true)
            ->where('starts_at', '<=', $this->now)
            ->where('ends_at', '>', $this->now)
            ->get(['name', 'ends_at'])
            ->each(function (object $campaign) use ($items): void {
                $items->push([
                    'title' => (string) $campaign->name,
                    'meta' => 'праздничная акция · до '.$this->dateTime(value: $campaign->ends_at),
                ]);
            });

        return $items;
    }

    /**
     * @return Collection<int, array{monster: string, player: string, turns: int, ago: string}>
     */
    public function bossKills(): Collection
    {
        return DB::table('boss_defeat_logs')
            ->leftJoin('monsters', 'monsters.id', '=', 'boss_defeat_logs.monster_id')
            ->leftJoin('players', 'players.id', '=', 'boss_defeat_logs.player_id')
            ->leftJoin('users', 'users.id', '=', 'players.user_id')
            ->where('boss_defeat_logs.created_at', '>=', $this->now->subDay())
            ->orderByDesc('boss_defeat_logs.created_at')
            ->limit(6)
            ->get(['monsters.name', 'monsters.name_legacy', 'users.name as player', 'boss_defeat_logs.turns_taken', 'boss_defeat_logs.created_at'])
            ->map(fn (object $row): array => [
                'monster' => $this->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Босс'),
                'player' => (string) ($row->player ?? '—'),
                'turns' => (int) $row->turns_taken,
                'ago' => $this->ago(value: $row->created_at),
            ]);
    }

    public function bossKillsCount(): int
    {
        return DB::table('boss_defeat_logs')->where('created_at', '>=', $this->now->subDay())->count();
    }

    public function dungeons(): DashboardDungeons
    {
        $runs = DB::table('dungeon_runs')
            ->where('created_at', '>=', $this->now->subDay())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $records = DB::table('dungeon_records')
            ->leftJoin('dungeons', 'dungeons.id', '=', 'dungeon_records.dungeon_id')
            ->leftJoin('users', 'users.id', '=', 'dungeon_records.user_id')
            ->where('dungeon_records.week_start', '>=', $this->now->startOfWeek()->toDateString())
            ->orderByDesc('dungeon_records.best_wave')
            ->limit(3)
            ->get(['dungeons.name', 'dungeons.name_legacy', 'users.name as player', 'dungeon_records.best_wave', 'dungeon_records.is_group'])
            ->map(fn (object $row): array => [
                'dungeon' => $this->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Данж'),
                'player' => (string) ($row->player ?? '—'),
                'wave' => (int) $row->best_wave,
                'group' => (bool) $row->is_group,
            ]);

        return new DashboardDungeons(
            active: DB::table('dungeon_runs')->where('status', 'active')->count(),
            finished: (int) ($runs['completed'] ?? 0) + (int) ($runs['finished'] ?? 0),
            failed: (int) ($runs['failed'] ?? 0) + (int) ($runs['abandoned'] ?? 0),
            clanBossActive: DB::table('clan_boss_runs')->where('status', 'active')->count(),
            records: $records,
        );
    }

    /**
     * @return Collection<int, array{map: string, weather: string, until: string}>
     */
    public function weather(): Collection
    {
        return DB::table('map_weather')
            ->join('maps', 'maps.id', '=', 'map_weather.map_id')
            ->whereNotNull('map_weather.weather')
            ->where(fn (Builder $query) => $query->whereNull('map_weather.ends_at')->orWhere('map_weather.ends_at', '>', $this->now))
            ->orderBy('maps.id')
            ->get(['maps.name', 'maps.name_legacy', 'map_weather.weather', 'map_weather.ends_at'])
            ->map(fn (object $row): array => [
                'map' => $this->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Карта'),
                'weather' => WeatherType::tryFrom((string) $row->weather)?->label() ?? (string) $row->weather,
                'until' => $row->ends_at !== null ? $this->dateTime(value: $row->ends_at) : '',
            ]);
    }

    // ------------------------------------------------------------------
    // 4. Экономика
    // ------------------------------------------------------------------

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
                value: $this->number(value: $goldInGame),
                icon: 'bx-coin-stack',
                hint: 'на руках + в банке · кристаллов: '.$this->number(value: $diamondsInGame),
                tone: 'gold',
            ),
            new DashboardTile(
                label: 'Ушло в магазины (24ч)',
                value: $this->number(value: $shopSpent),
                icon: 'bx-cart',
                hint: 'кристаллов: '.$this->number(value: $shopDiamonds),
                url: $this->routeOrNull(name: 'admin.purchase_logs.index'),
                tone: 'danger',
            ),
            new DashboardTile(
                label: 'Пришло от продажи вещей (24ч)',
                value: $this->number(value: $soldItems),
                icon: 'bx-money',
                hint: 'продажа предметов в магазин',
                url: $this->routeOrNull(name: 'admin.item_logs'),
                tone: 'success',
            ),
            new DashboardTile(
                label: 'Банк (24ч)',
                value: '+'.$this->number(value: (int) ($bank['deposit'] ?? 0)),
                icon: 'bx-building-house',
                hint: 'снято: '.$this->number(value: (int) ($bank['withdraw'] ?? 0)),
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
                'item' => $this->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Предмет'),
                'count' => (int) $row->count,
                'price' => (int) $row->price,
                'ago' => $this->ago(value: $row->created_at),
            ]);

        return new DashboardAuction(
            activeLots: DB::table('auctions')->count(),
            turnover: (int) DB::table('auction_histories')->where('created_at', '>=', $weekAgo)->sum('price'),
            deals: DB::table('auction_histories')->where('created_at', '>=', $weekAgo)->count(),
            topDeals: $topDeals,
        );
    }

    /**
     * Продажа / передача / выброс предметов редкости эпик и выше за сутки.
     *
     * @return Collection<int, array{item: string, rarity: string, action: string, user: string, target: ?string, ago: string}>
     */
    public function rareItemMovements(): Collection
    {
        return DB::table('item_action_logs')
            ->join('share_items', 'share_items.id', '=', 'item_action_logs.share_item_id')
            ->leftJoin('users', 'users.id', '=', 'item_action_logs.user_id')
            ->leftJoin('users as target', 'target.id', '=', 'item_action_logs.target_user_id')
            ->where('item_action_logs.created_at', '>=', $this->now->subDay())
            ->whereIn('share_items.rarity', self::RARE_RARITIES)
            ->orderByDesc('item_action_logs.created_at')
            ->limit(8)
            ->get([
                'item_action_logs.item_name', 'item_action_logs.upgrade_lvl', 'item_action_logs.action',
                'item_action_logs.created_at', 'share_items.rarity', 'users.name as user', 'target.name as target',
            ])
            ->map(fn (object $row): array => [
                'item' => $row->item_name.((int) $row->upgrade_lvl > 0 ? ' +'.$row->upgrade_lvl : ''),
                'rarity' => (string) $row->rarity,
                'action' => match ($row->action) {
                    'sell' => 'продал',
                    'give' => 'передал',
                    'trade' => 'отдал в торге',
                    'drop' => 'выбросил',
                    default => (string) $row->action,
                },
                'user' => (string) ($row->user ?? '—'),
                'target' => $row->target,
                'ago' => $this->ago(value: $row->created_at),
            ]);
    }

    /**
     * Заметный дроп за сутки: всё с боссов + предметы эпик и выше с обычных мобов.
     *
     * @return Collection<int, array{item: string, count: int, rarity: ?string, monster: string, boss: bool, player: string, ago: string}>
     */
    public function notableDrops(): Collection
    {
        if (! Schema::hasTable('monster_drop_logs')) {
            return collect();
        }

        return DB::table('monster_drop_logs')
            ->leftJoin('share_items', 'share_items.id', '=', 'monster_drop_logs.share_item_id')
            ->leftJoin('users', 'users.id', '=', 'monster_drop_logs.user_id')
            ->where('monster_drop_logs.created_at', '>=', $this->now->subDay())
            ->where(fn (Builder $query) => $query
                ->where('monster_drop_logs.is_boss', true)
                ->orWhereIn('share_items.rarity', self::RARE_RARITIES))
            ->orderByDesc('monster_drop_logs.id')
            ->limit(8)
            ->get([
                'monster_drop_logs.item_name', 'monster_drop_logs.count', 'monster_drop_logs.monster_name',
                'monster_drop_logs.is_boss', 'monster_drop_logs.created_at', 'share_items.rarity', 'users.name as player',
            ])
            ->map(fn (object $row): array => [
                'item' => (string) $row->item_name,
                'count' => (int) $row->count,
                'rarity' => $row->rarity,
                'monster' => (string) ($row->monster_name ?? '—'),
                'boss' => (bool) $row->is_boss,
                'player' => (string) ($row->player ?? '—'),
                'ago' => $this->ago(value: $row->created_at),
            ]);
    }

    public function dropsCount(): int
    {
        return Schema::hasTable('monster_drop_logs')
            ? DB::table('monster_drop_logs')->where('created_at', '>=', $this->now->subDay())->count()
            : 0;
    }

    // ------------------------------------------------------------------
    // 5. Графики
    // ------------------------------------------------------------------

    /**
     * @return Collection<int, DashboardSeries>
     */
    public function activityCharts(): Collection
    {
        $from = $this->now->subDays(self::CHART_DAYS - 1)->startOfDay();

        $activeUsers = DB::table('login_histories')
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(DISTINCT user_id) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $registrations = DB::table('users')
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $battles = DB::table('battles')
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $revenue = DB::table('payment_orders')
            ->where('status', 'paid')
            ->where('paid_at', '>=', $from)
            ->selectRaw('DATE(paid_at) as day, SUM(amount_minor) as total')
            ->groupBy('day')
            ->pluck('total', 'day')
            ->map(fn (mixed $minor): float => round((int) $minor / 100, 2));

        $currency = (string) (DB::table('payment_orders')->where('status', 'paid')->value('currency') ?? 'USD');

        return collect([
            $this->dailySeries(title: 'Игроки, заходившие в игру', values: $activeUsers, from: $from, totalMode: 'max'),
            $this->dailySeries(title: 'Регистрации', values: $registrations, from: $from),
            $this->dailySeries(title: 'Бои', values: $battles, from: $from),
            $this->dailySeries(title: 'Доход, '.$currency, values: $revenue, from: $from, unit: ' '.$currency),
        ]);
    }

    public function levelDistribution(): DashboardSeries
    {
        $rows = DB::table('players')
            ->where('is_main', true)
            ->selectRaw('lvl, COUNT(*) as total')
            ->groupBy('lvl')
            ->orderBy('lvl')
            ->pluck('total', 'lvl');

        // Сплошная шкала уровней (пустые уровни тоже видны), при большом разбросе — корзины по N уровней.
        $maxLevel = max(1, (int) $rows->keys()->max());
        $bucket = max(1, (int) ceil($maxLevel / 30));
        $points = collect();

        for ($from = 1; $from <= $maxLevel; $from += $bucket) {
            $to = min($maxLevel, $from + $bucket - 1);
            $total = 0;

            for ($level = $from; $level <= $to; $level++) {
                $total += (int) ($rows[$level] ?? 0);
            }

            $range = $from === $to ? (string) $from : $from.'–'.$to;
            $points->push([
                'label' => $range,
                'tip' => sprintf('%s ур. — %s перс.', $range, $this->number(value: $total)),
                'value' => (float) $total,
            ]);
        }

        return new DashboardSeries(
            title: 'Игроки по уровням',
            total: $this->number(value: (int) $rows->sum()).' перс.',
            points: $points,
        );
    }

    /**
     * @return Collection<int, array{name: string, total: int, share: int}>
     */
    public function raceDistribution(): Collection
    {
        $rows = DB::table('players')
            ->join('races', 'races.id', '=', 'players.race_id')
            ->where('players.is_main', true)
            ->groupBy('races.id', 'races.name', 'races.name_legacy')
            ->orderByDesc('total')
            ->get(['races.name', 'races.name_legacy', DB::raw('COUNT(*) as total')]);

        $sum = max(1, (int) $rows->sum('total'));

        return $rows->map(fn (object $row): array => [
            'name' => $this->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Раса'),
            'total' => (int) $row->total,
            'share' => (int) round($row->total / $sum * 100),
        ]);
    }

    // ------------------------------------------------------------------
    // Помощники
    // ------------------------------------------------------------------

    /**
     * @param  Collection<string, mixed>  $values
     */
    private function dailySeries(string $title, Collection $values, CarbonImmutable $from, string $unit = '', string $totalMode = 'sum'): DashboardSeries
    {
        $points = collect();

        for ($i = 0; $i < self::CHART_DAYS; $i++) {
            $day = $from->addDays($i);
            $value = (float) ($values[$day->toDateString()] ?? 0);

            $points->push([
                'label' => $day->format('d.m'),
                'tip' => $day->translatedFormat('D, d M').': '.$this->number(value: $value).$unit,
                'value' => $value,
            ]);
        }

        $total = $totalMode === 'max'
            ? 'пик '.$this->number(value: (float) $points->max('value'))
            : $this->number(value: (float) $points->sum('value')).$unit.' за '.self::CHART_DAYS.' дн.';

        return new DashboardSeries(title: $title, total: $total, points: $points, unit: $unit);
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
            ->map(fn (object $row): string => $this->money(minor: (int) $row->total, currency: (string) $row->currency))
            ->implode(' + ');
    }

    private function money(int $minor, string $currency): string
    {
        return number_format(num: $minor / 100, decimals: 2, decimal_separator: ',', thousands_separator: ' ').' '.$currency;
    }

    private function number(int|float $value): string
    {
        $decimals = is_float($value) && floor($value) !== $value ? 2 : 0;

        return number_format(num: $value, decimals: $decimals, decimal_separator: ',', thousands_separator: ' ');
    }

    private function translated(?string $json, ?string $legacy, string $fallback): string
    {
        if ($json !== null && $json !== '') {
            $decoded = json_decode($json, true);

            if (is_array($decoded)) {
                $value = $decoded[app()->getLocale()] ?? $decoded['ru'] ?? reset($decoded);

                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        return $legacy !== null && $legacy !== '' ? $legacy : $fallback;
    }

    private function ago(mixed $value): string
    {
        return $value !== null ? CarbonImmutable::parse($value)->diffForHumans() : '—';
    }

    private function dateTime(mixed $value): string
    {
        return $value !== null ? CarbonImmutable::parse($value)->format('d.m H:i') : '—';
    }

    private function routeOrNull(string $name): ?string
    {
        return Route::has($name) ? route($name) : null;
    }
}
