<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\Queries;

use App\Modules\AdminDashboard\Application\Services\DashboardFormatter;
use App\Modules\Share\Infrastructure\Persistence\SchemaTables;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Движение ценных предметов: редкие продажи/передачи и заметный дроп за сутки. */
final class ItemFlow
{
    private const RARE_RARITIES = ['epic', 'legendary', 'heroic'];

    private CarbonImmutable $now;

    public function __construct(private readonly DashboardFormatter $format, private readonly SchemaTables $tables)
    {
        $this->now = CarbonImmutable::now();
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
                'ago' => $this->format->ago(value: $row->created_at),
            ]);
    }

    /**
     * Заметный дроп за сутки: всё с боссов + предметы эпик и выше с обычных мобов.
     *
     * @return Collection<int, array{item: string, count: int, rarity: ?string, monster: string, boss: bool, player: string, ago: string}>
     */
    public function notableDrops(): Collection
    {
        if (! $this->tables->has('monster_drop_logs')) {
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
                'ago' => $this->format->ago(value: $row->created_at),
            ]);
    }

    public function dropsCount(): int
    {
        return $this->tables->has('monster_drop_logs')
            ? DB::table('monster_drop_logs')->where('created_at', '>=', $this->now->subDay())->count()
            : 0;
    }
}
