<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Application\DTOs\MonsterDropLogFilters;
use App\Modules\Battle\Application\DTOs\MonsterDropLogSummary;
use App\Modules\Battle\Domain\Enums\MonsterDropDelivery;
use App\Modules\Battle\Infrastructure\Persistence\Models\MonsterDropLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class GetMonsterDropLogs
{
    private const PER_PAGE = 50;

    /**
     * @return LengthAwarePaginator<int, MonsterDropLog>
     */
    public function execute(MonsterDropLogFilters $filters): LengthAwarePaginator
    {
        return $this->query(filters: $filters)
            ->with(['user:id,name,player_id', 'pickedUpBy:id,name,player_id', 'shareItem:id,rarity,image'])
            ->orderByDesc('id')
            ->paginate(perPage: self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Что стало с предметом, выпавшим на землю: поднят / лежит / в чьём-то рюкзаке / исчез.
     *
     * @param  LengthAwarePaginator<int, MonsterDropLog>  $logs
     * @return Collection<int, string> ключ — id строки лога
     */
    public function groundFates(LengthAwarePaginator $logs): Collection
    {
        $pending = collect($logs->items())
            ->filter(fn (MonsterDropLog $log): bool => $log->delivery === MonsterDropDelivery::GROUND
                && $log->picked_up_at === null
                && $log->item_id !== null);

        $itemIds = $pending->pluck('item_id')->unique()->values();

        if ($itemIds->isEmpty()) {
            return collect();
        }

        $onGround = DB::table('item_on_locations')->whereIn('item_id', $itemIds)->pluck('item_id')->flip();
        $holders = DB::table('backpacks')
            ->join('users', 'users.id', '=', 'backpacks.user_id')
            ->whereIn('backpacks.item_id', $itemIds)
            ->pluck('users.name', 'backpacks.item_id');

        return $pending->mapWithKeys(fn (MonsterDropLog $log): array => [
            $log->id => match (true) {
                $onGround->has($log->item_id) => 'Лежит на земле',
                $holders->has($log->item_id) => 'В рюкзаке: '.$holders[$log->item_id],
                default => 'Поднят или исчез',
            },
        ]);
    }

    public function summary(MonsterDropLogFilters $filters): MonsterDropLogSummary
    {
        $row = $this->query(filters: $filters)
            ->toBase()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(count), 0) as items, COALESCE(SUM(CASE WHEN is_boss = 1 THEN 1 ELSE 0 END), 0) as bosses, COUNT(DISTINCT user_id) as players')
            ->first();

        return new MonsterDropLogSummary(
            drops: (int) ($row->total ?? 0),
            items: (int) ($row->items ?? 0),
            bossDrops: (int) ($row->bosses ?? 0),
            players: (int) ($row->players ?? 0),
        );
    }

    /**
     * @return Builder<MonsterDropLog>
     */
    private function query(MonsterDropLogFilters $filters): Builder
    {
        $since = $filters->since();

        return MonsterDropLog::query()
            ->when($since !== null, fn (Builder $query) => $query->where('monster_drop_logs.created_at', '>=', $since))
            ->when($filters->item !== '', fn (Builder $query) => $query->where('item_name', 'like', '%'.$filters->item.'%'))
            ->when($filters->monster !== '', fn (Builder $query) => $query->where('monster_name', 'like', '%'.$filters->monster.'%'))
            ->when($filters->user !== '', fn (Builder $query) => $query->whereHas(
                'user',
                fn (Builder $user) => $user->where('name', 'like', '%'.$filters->user.'%'),
            ))
            ->when($filters->bossOnly, fn (Builder $query) => $query->where('is_boss', true))
            ->when($filters->delivery !== null, fn (Builder $query) => $query->where('delivery', $filters->delivery->value))
            ->when($filters->rarity !== null, fn (Builder $query) => $query->whereHas(
                'shareItem',
                fn (Builder $item) => $item->where('rarity', $filters->rarity->value),
            ));
    }
}
