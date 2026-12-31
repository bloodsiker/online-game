<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\DTOs\DashboardSeries;
use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Блок 5 дашборда: графики активности за две недели, уровни и расы игроков. */
final class ActivityCharts
{
    private const CHART_DAYS = 14;

    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format)
    {
        $this->now = CarbonImmutable::now();
    }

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
                'tip' => sprintf('%s ур. — %s перс.', $range, $this->format->number(value: $total)),
                'value' => (float) $total,
            ]);
        }

        return new DashboardSeries(
            title: 'Игроки по уровням',
            total: $this->format->number(value: (int) $rows->sum()).' перс.',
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
            'name' => $this->format->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Раса'),
            'total' => (int) $row->total,
            'share' => (int) round($row->total / $sum * 100),
        ]);
    }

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
                'tip' => $day->translatedFormat('D, d M').': '.$this->format->number(value: $value).$unit,
                'value' => $value,
            ]);
        }

        $total = $totalMode === 'max'
            ? 'пик '.$this->format->number(value: (float) $points->max('value'))
            : $this->format->number(value: (float) $points->sum('value')).$unit.' за '.self::CHART_DAYS.' дн.';

        return new DashboardSeries(title: $title, total: $total, points: $points, unit: $unit);
    }
}
