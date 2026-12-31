<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\DTOs\DashboardAlert;
use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Блок 2 дашборда: то, что требует реакции администрации. */
final class AttentionAlerts
{
    private const PAYMENT_STUCK_MINUTES = 30;

    private const SUSPICIOUS_IP_ACCOUNTS = 3;

    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format)
    {
        $this->now = CarbonImmutable::now();
    }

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
                $this->format->ago(value: $row->created_at),
            ))->values(),
            url: $this->format->routeOrNull(name: 'admin.post.administration.index'),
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
            $details->push(sprintf('Очередь: %d упавших задач, последняя %s', $failedJobs, $this->format->ago(value: $lastFailedJob)));
        }

        foreach ($failedTasks->take(3) as $task) {
            $details->push(sprintf(
                'Планировщик: %s — %s (%s)',
                $task->task_key,
                mb_strimwidth(trim((string) ($task->error ?? 'ошибка')), 0, 80, '…'),
                $this->format->ago(value: $task->created_at),
            ));
        }

        $count = $failedJobs + $failedTasks->count();

        return new DashboardAlert(
            title: 'Упавшие задачи',
            count: $count,
            icon: 'bx-error-circle',
            level: $count === 0 ? 'ok' : 'critical',
            details: $details,
            url: $this->format->routeOrNull(name: 'admin.scheduled_tasks.index'),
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
                $this->format->money(minor: (int) $row->amount_minor, currency: (string) $row->currency),
                $this->format->ago(value: $row->created_at),
            ))->values(),
            url: $this->format->routeOrNull(name: 'admin.payment_orders.index'),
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
            url: $this->format->routeOrNull(name: 'admin.login_history.index'),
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
            $details->push(sprintf('Тюрьма: %s — до %s', $row->user_name ?? 'игрок', $this->format->dateTime(value: $row->release_at)));
        }

        foreach ($mutes->take(3) as $row) {
            $details->push(sprintf(
                'Мут: %s — %s',
                $row->name,
                $row->expires_at !== null ? 'до '.$this->format->dateTime(value: $row->expires_at) : 'бессрочно',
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
}
