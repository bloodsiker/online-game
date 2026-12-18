<?php

declare(strict_types=1);

namespace App\Modules\Clan\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use App\Modules\Clan\Domain\Services\ClanWarehouseBuildProgress;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Данные раздела «Постройка» кланового хранилища: требования уровня, прогресс и вклад игроков. */
class GetClanWarehouseBuildPage
{
    /** Картинка монет в постройке — предмет «Горстка монет». */
    private const COIN_IMAGE_ITEM_ID = 1690;

    /** @return array<string, mixed>|null null — уровни постройки ещё не настроены */
    public function execute(User $user, Clan $clan, ?int $requestedLevel, string $baseUrl): ?array
    {
        $levels = ClanWarehouseLevel::query()->orderBy('level')->get(['id', 'level', 'capacity']);
        if ($levels->isEmpty()) {
            return null;
        }

        $current = (int) $clan->warehouse_level;
        $next = $current + 1;
        $maxLevel = (int) $levels->max('level');
        $viewLevel = $requestedLevel !== null && $levels->contains('level', $requestedLevel)
            ? $requestedLevel
            : min($next, $maxLevel);

        $level = ClanWarehouseLevel::with('items.shareItem')->where('level', $viewLevel)->firstOrFail();
        $contributions = ClanWarehouseContribution::with('user:id,name')
            ->where('clan_id', $clan->id)->where('level', $viewLevel)->get();
        $progress = ClanWarehouseBuildProgress::forLevel($level, $contributions);
        $isCurrent = $viewLevel === $next;

        $owned = Backpack::query()
            ->join('items', 'items.id', '=', 'backpacks.item_id')
            ->where('backpacks.user_id', $user->id)->where('equipped', 0)
            ->whereIn('items.share_item_id', $level->items->pluck('share_item_id'))
            ->groupBy('items.share_item_id')
            ->selectRaw('items.share_item_id as share_item_id, SUM(backpacks.count) as total')
            ->pluck('total', 'share_item_id');

        $requirements = [];
        if ($level->money > 0) {
            $requirements[] = [
                'key' => ClanWarehouseContribution::MONEY, 'money' => true, 'name' => __('Монеты'),
                'image' => ShareItem::query()->find(self::COIN_IMAGE_ITEM_ID)?->image ?? '/img/icon/m_game.gif', 'color' => '#8d2616', 'required' => (int) $level->money,
                'contributed' => $progress->contributed(ClanWarehouseContribution::MONEY),
                'owned' => (int) $user->money,
            ];
        }
        foreach ($level->items as $item) {
            if ($item->count <= 0) {
                continue;
            }
            $requirements[] = [
                'key' => (int) $item->share_item_id, 'money' => false,
                'name' => $item->shareItem?->name ?? '#'.$item->share_item_id,
                'image' => $item->shareItem?->image, 'color' => $item->shareItem?->rarity?->color() ?? '#666666',
                'required' => (int) $item->count,
                'contributed' => $progress->contributed((int) $item->share_item_id),
                'owned' => (int) ($owned[$item->share_item_id] ?? 0),
            ];
        }

        $names = $contributions->mapWithKeys(fn (ClanWarehouseContribution $row): array => [$row->user_id => $row->user?->name ?? '—']);
        $contributors = [];
        foreach ($progress->userIds() as $userId) {
            $amounts = [];
            foreach ($requirements as $requirement) {
                $amounts[$requirement['key']] = $progress->userAmount($userId, $requirement['key']);
            }
            $contributors[] = [
                'name' => $names[$userId] ?? '—', 'isMe' => $userId === (int) $user->id,
                'percent' => $progress->userPercent($userId), 'amounts' => $amounts,
            ];
        }

        return [
            'level' => $current,
            'maxLevel' => $maxLevel,
            'viewLevel' => $viewLevel,
            'isCurrent' => $isCurrent,
            'isBuilt' => $viewLevel <= $current,
            'isMaxed' => $current >= $maxLevel,
            'capacity' => (int) $level->capacity,
            'percent' => $progress->percent(),
            'canUpgrade' => $isCurrent && $progress->isComplete(),
            'requirements' => $requirements,
            'contributors' => $contributors,
            'levels' => $levels->filter(fn (ClanWarehouseLevel $row): bool => $row->level <= $next)
                ->map(fn (ClanWarehouseLevel $row): array => [
                    'value' => (int) $row->level,
                    'label' => __('Уровень :level', ['level' => $row->level]).' — '.($row->level <= $current ? __('построен') : __('строится')),
                    'url' => $baseUrl.'?level='.$row->level,
                ])->values()->all(),
            'contributeUrl' => $baseUrl,
        ];
    }
}
