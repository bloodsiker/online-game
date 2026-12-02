<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Services;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\DTOs\WarehousePageDTO;
use Illuminate\Pagination\LengthAwarePaginator;

final class WarehousePagePresenter
{
    public function personal(WarehousePageDTO $page, string $mode): array
    {
        $data = $this->base($page->warehouseId, $mode, false);

        return $data + [
            'money' => $page->money,
            'diamonds' => $page->diamonds,
            'used' => $page->countInWarehouse,
            'capacity' => $page->warehouseCapacity,
            'tooltips' => $page->tooltips,
            'items' => array_map(static fn ($item) => (array) $item + ['key' => $item->itemId], $page->items),
        ];
    }

    public function clan(Structure $structure, Clan $clan, string $mode, iterable $items, int $used, array $tooltips, ?LengthAwarePaginator $logs = null): array
    {
        $data = $this->base((int) $structure->id, $mode, true);
        $rows = [];
        foreach ($items as $entry) {
            $item = $entry->item;
            $info = $item?->itemInfo;
            $rows[] = [
                'id' => (int) $entry->id,
                'key' => $mode === 'put' ? (int) $entry->item_id : (int) $entry->id,
                'itemId' => (int) $entry->item_id,
                'count' => (int) $entry->count,
                'image' => $info?->image,
                'name' => $item?->getNameWithTreasureTerritory() ?? __('Предмет удалён'),
                'typeName' => $info?->getTypeName(),
                'infoUrl' => $item ? route('items.info', ['id' => $item->id]) : null,
                'depositor' => $mode === 'take' ? $entry->depositor?->name : null,
                'date' => $entry->created_at?->format('d.m.Y H:i'),
                'user' => $mode === 'logs' ? $entry->user?->name : null,
                'action' => $mode === 'logs' ? __($entry->action->label()) : null,
                'isPut' => $mode === 'logs' ? $entry->action->isPut() : null,
            ];
        }

        return $data + [
            'clanName' => (string) $clan->name,
            'structureName' => (string) $structure->name,
            'used' => $used,
            'capacity' => (int) $clan->warehouse_capacity,
            'tooltips' => $tooltips,
            'items' => $rows,
            'pagination' => $logs ? [
                'current' => $logs->currentPage(), 'last' => $logs->lastPage(),
                'previous' => $logs->previousPageUrl(), 'next' => $logs->nextPageUrl(),
                'pages' => $logs->getUrlRange(max(1, $logs->currentPage() - 5), min($logs->lastPage(), $logs->currentPage() + 5)),
                'firstUrl' => $logs->url(1), 'lastUrl' => $logs->url($logs->lastPage()),
            ] : null,
        ];
    }

    private function base(int $id, string $mode, bool $clan): array
    {
        $put = route($clan ? 'clan.warehouse' : 'warehouse', ['id' => $id]);
        $take = route($clan ? 'clan.warehouse.take' : 'warehouse.take_item', ['id' => $id]);
        $tabs = [
            ['key' => 'put', 'label' => __($clan ? 'Положить' : 'Оставить'), 'url' => $put],
            ['key' => 'take', 'label' => __('Забрать'), 'url' => $take],
        ];
        if ($clan) {
            $tabs[] = ['key' => 'logs', 'label' => __('Журнал'), 'url' => route('clan.warehouse.logs', ['id' => $id])];
        }
        $labels = [];
        foreach (['Монет:', 'Вместимость:', 'Клан:', 'Вместимость хранилища:', 'Хранилище:', 'К-во (шт)', 'Товар', 'Предмет', 'Владелец', 'Тип предмета', 'Положил:', 'Дата', 'Игрок', 'К-во', 'Действие', 'Журнал пуст', 'Хранилище клана пусто', 'Уменьшить кол-во', 'Увеличить кол-во', 'Количество', 'Обновить', 'Не удалось выполнить действие.', 'Не удалось обновить хранилище.', 'Выберите предмет'] as $key) {
            $labels[$key] = __($key);
        }

        return [
            'clan' => $clan, 'mode' => $mode, 'tabs' => $tabs,
            'exit' => ['label' => __($clan ? 'Клан' : 'Выход'), 'url' => route($clan ? 'clan.member' : 'location')],
            'actionUrl' => $mode === 'put' ? $put : $take,
            'actionLabel' => __($mode === 'put' ? ($clan ? 'положить' : 'оставить') : 'забрать'),
            'labels' => $labels,
        ];
    }
}
