<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\DTOs\DashboardDungeons;
use App\Modules\AdminDashboard\Application\DTOs\DashboardFestival;
use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use App\Modules\Weather\Domain\Enums\WeatherType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Блок 3 дашборда: живой мир — события, фестиваль, акции, боссы, данжи и погода. */
final class LiveWorld
{
    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format)
    {
        $this->now = CarbonImmutable::now();
    }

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
                'title' => $this->format->translated(json: $row->title, legacy: $row->title_legacy, fallback: 'Событие'),
                'progress' => (int) $row->global_limit > 0
                    ? (int) min(100, round($row->collected_count / $row->global_limit * 100))
                    : null,
                'meta' => sprintf(
                    'собрано %s%s · до %s',
                    $this->format->number(value: (int) $row->collected_count),
                    (int) $row->global_limit > 0 ? ' из '.$this->format->number(value: (int) $row->global_limit) : '',
                    $this->format->dateTime(value: $row->ends_at),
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
            'collection' => 'сбор до '.$this->format->dateTime(value: $festival->collection_ends_at),
            'rewards' => 'награды до '.$this->format->dateTime(value: $festival->ends_at),
            default => 'завершён '.$this->format->dateTime(value: $festival->ends_at),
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
                    'meta' => 'праздничная акция · до '.$this->format->dateTime(value: $campaign->ends_at),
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
                'monster' => $this->format->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Босс'),
                'player' => (string) ($row->player ?? '—'),
                'turns' => (int) $row->turns_taken,
                'ago' => $this->format->ago(value: $row->created_at),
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
                'dungeon' => $this->format->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Данж'),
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
                'map' => $this->format->translated(json: $row->name, legacy: $row->name_legacy, fallback: 'Карта'),
                'weather' => WeatherType::tryFrom((string) $row->weather)?->label() ?? (string) $row->weather,
                'until' => $row->ends_at !== null ? $this->format->dateTime(value: $row->ends_at) : '',
            ]);
    }
}
