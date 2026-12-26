<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Services;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\DTOs\WarehousePageDTO;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryRouteDuration;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryService;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryTariff;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseDelivery;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

final class WarehousePagePresenter
{
    public function __construct(
        private readonly WarehouseDeliveryService $deliveries,
        private readonly WarehouseDeliveryRouteDuration $routeDuration,
    ) {}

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
                'price' => (int) ($info?->price ?? 0),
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
            'warehouseLevel' => max(1, (int) $clan->warehouse_level),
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
        $structure = Structure::findOrFail($id);
        $put = route($clan ? 'clan.warehouse' : 'warehouse', ['id' => $id]);
        $take = route($clan ? 'clan.warehouse.take' : 'warehouse.take_item', ['id' => $id]);
        $tabs = [
            ['key' => 'put', 'label' => __($clan ? 'Положить' : 'Оставить'), 'url' => $put],
            ['key' => 'take', 'label' => __('Забрать'), 'url' => $take],
        ];
        if ($clan) {
            $tabs[] = ['key' => 'logs', 'label' => __('Журнал'), 'url' => route('clan.warehouse.logs', ['id' => $id])];
            $tabs[] = ['key' => 'build', 'label' => __('Постройка'), 'url' => route('clan.warehouse.build', ['id' => $id])];
        }
        $remoteUrl = route($clan ? 'clan.warehouse.remote' : 'warehouse.remote', ['id' => $id]);
        $linked = $structure->warehouse_network_id
            ? WarehouseNetwork::linkedWarehouses($structure)->with('location.map')->orderBy('id')->get() : collect();
        if ($linked->isNotEmpty()) {
            $tabs[] = ['key' => 'remote', 'label' => __('Другие города'), 'url' => $remoteUrl];
        }
        $labels = [];
        foreach (['Монет:', 'Вместимость:', 'Клан:', 'Уровень хранилища:', 'Вместимость хранилища:', 'Хранилище:', 'К-во (шт)', 'Товар', 'Предмет', 'Владелец', 'Тип предмета', 'Положил:', 'Дата', 'Игрок', 'К-во', 'Действие', 'Журнал пуст', 'Хранилище клана пусто', 'Уменьшить кол-во', 'Увеличить кол-во', 'Количество', 'Обновить', 'Не удалось выполнить действие.', 'Не удалось обновить хранилище.', 'Выберите предмет', 'Другие города', 'Только просмотр. Чтобы положить или забрать предметы, посетите это хранилище.', 'Хранилище пусто', 'Предметы оставлены на хранение', 'шт.'] as $key) {
            $labels[$key] = __($key);
        }
        foreach (['Предметы в хранилище', 'Доставить предметы', 'Доставка', 'Количество', 'Стоимость доставки:', 'Срок доставки зависит от расстояния между городами.', 'Базовая стоимость — 10% от цены выбранных предметов с учётом количества. Ускорение сокращает время и увеличивает стоимость.', 'Скорость доставки:', 'Время доставки:', 'Обычная скорость', 'Максимальная скорость', 'Отправить', 'Отмена', 'В пути', 'Доставлено', 'м', 'с', 'Закрыть', 'Доставка отправлена.', 'Предметы можно забрать на месте или заказать доставку в текущее хранилище.'] as $key) {
            $labels[$key] = __($key);
        }
        $deliveries = [];
        if ($user = Auth::user()) {
            $orders = $this->deliveries->scopeOwner(WarehouseDelivery::query(), $user)
                ->where(fn ($query) => $query->where('target_structure_id', $id)->orWhere('source_structure_id', $id))
                ->where(fn ($query) => $query->whereNull('delivered_at')->orWhere('delivered_at', '>=', now()->subMinute()))
                ->with(['source.location.map', 'target.location.map'])->orderByDesc('id')->limit(20)->get();
            $deliveries = $orders->map(static fn (WarehouseDelivery $order): array => [
                'id' => $order->id, 'fee' => (int) $order->fee, 'quantity' => (int) $order->quantity,
                'startedAt' => $order->created_at->getTimestamp(), 'arrivesAt' => $order->arrives_at->getTimestamp(),
                'delivered' => $order->delivered_at !== null, 'deliveredAt' => $order->delivered_at?->getTimestamp(),
                'source' => (string) ($order->source?->location?->map?->name ?? $order->source?->name),
                'target' => (string) ($order->target?->location?->map?->name ?? $order->target?->name),
            ])->all();
        }

        return [
            'clan' => $clan, 'mode' => $mode, 'tabs' => $tabs,
            'exit' => ['label' => __($clan ? 'Клан' : 'Выход'), 'url' => route($clan ? 'clan.member' : 'location')],
            'actionUrl' => $mode === 'put' ? $put : $take,
            'actionLabel' => __($mode === 'put' ? ($clan ? 'положить' : 'оставить') : 'забрать'),
            'labels' => $labels,
            'deliveries' => $deliveries, 'serverTime' => now()->getTimestamp(),
            'deliveryUrl' => route($clan ? 'clan.warehouse.delivery' : 'warehouse.delivery', ['id' => $id]),
            'linkedWarehouses' => $linked->map(static fn (Structure $warehouse): array => [
                'id' => (int) $warehouse->id,
                'label' => ($warehouse->location?->map?->name ?? $warehouse->location?->name).' — '.$warehouse->name,
                'url' => $remoteUrl.'?warehouse_id='.$warehouse->id,
            ])->all(),
        ];
    }

    public function remote(Structure $source, Structure $target, array $content): array
    {
        $baseDuration = $this->routeDuration->forStructures($target, $source);

        return array_replace($content, $this->base((int) $source->id, 'remote', $source->isClanWarehouse()), [
            'actionUrl' => null,
            'remoteWarehouseId' => (int) $target->id,
            'structureName' => (string) $target->name,
            'baseDurationSeconds' => $baseDuration,
            'speedOptions' => WarehouseDeliveryTariff::options($baseDuration),
        ]);
    }
}
