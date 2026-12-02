<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\Services;

use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Enums\ClanWarehouseAction;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Clan\Domain\Models\ClanWarehouseLog;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\Warehouse;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseDelivery;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final class WarehouseDeliveryService
{
    public function __construct(
        private readonly WarehouseMutex $mutex,
        private readonly WarehouseDeliveryRouteDuration $routeDuration,
    ) {}

    public function create(User $user, int $targetId, int $sourceId, array $selection, string $requestId, int $speedLevel = 1): WarehouseDelivery
    {
        $this->require($speedLevel >= 1 && $speedLevel <= 5, 'Выберите допустимую скорость доставки.');
        $target = Structure::findOrFail($targetId);
        $isClan = $target->isClanWarehouse();
        $clanId = $isClan ? $user->clanMembership?->clan_id : null;

        return $this->mutex->run($user, [$sourceId, $targetId], $clanId, function () use ($user, $targetId, $sourceId, $selection, $requestId, $isClan, $clanId, $speedLevel): WarehouseDelivery {
            $target = Structure::findOrFail($targetId);
            abort_unless($target->is_active && (int) $target->location_id === (int) $user->location_id, 403);
            abort_unless(($target->isWarehouse() || $target->isClanWarehouse()) && $target->isClanWarehouse() === $isClan, 404);
            $this->require($target->warehouse_network_id !== null, 'Хранилища не связаны.');
            $source = WarehouseNetwork::linkedWarehouses($target)->whereKey($sourceId)->first();
            $this->require($source !== null, 'Хранилища не связаны.');
            $baseDuration = $this->routeDuration->forStructures($source, $target);
            if ($isClan) {
                $membership = $user->clanMembership;
                $this->require($membership !== null && (int) $membership->clan_id === (int) $clanId, 'Вы не состоите в клане.');
                $this->require($membership->clan->hasPaidTax(), 'Клановое хранилище заблокировано до оплаты ежемесячного налога.');
                $this->require($membership->role?->hasPermission(ClanPermission::WITHDRAW_ITEMS) === true && $membership->role?->hasPermission(ClanPermission::DEPOSIT) === true, 'Для доставки нужны права забирать и вносить предметы клана.');
            }
            foreach ([[$source, 'take_item'], [$target, 'put_item']] as [$structure, $alias]) {
                $this->require(! $structure->actions()->where('alias', $alias)->wherePivot('is_active', false)->exists(), 'Действие временно недоступно.');
            }
            $existing = WarehouseDelivery::query()->where('user_id', $user->id)->where('request_id', $requestId)->first();
            if ($existing) {
                $this->require((int) $existing->source_structure_id === $sourceId && (int) $existing->target_structure_id === $targetId && $existing->clan_id == $clanId, 'Запрос доставки уже использован.');

                return $existing;
            }

            $model = $isClan ? ClanWarehouse::class : Warehouse::class;
            $ownerColumn = $isClan ? 'clan_id' : 'user_id';
            $ownerId = $isClan ? $clanId : $user->id;
            $items = $model::query()->with('item.itemInfo')->where($ownerColumn, $ownerId)->where('structure_id', $sourceId)
                ->whereNull('delivery_id')->whereIn('id', array_keys($selection))->orderBy('id')->lockForUpdate()->get();
            $this->require($items->isNotEmpty() && $items->count() === count($selection), 'Выбранные предметы больше недоступны.');
            $prices = [];
            foreach ($items as $entry) {
                $quantity = (int) $selection[$entry->id];
                $this->require($quantity > 0 && $quantity <= $entry->count && $entry->item?->itemInfo !== null, 'Выбранные предметы больше недоступны.');
                $prices[] = ['price' => (int) $entry->item->itemInfo->price, 'count' => $quantity];
            }
            $fee = WarehouseDeliveryTariff::price(WarehouseDeliveryFee::calculate($prices), $speedLevel);
            $duration = WarehouseDeliveryTariff::duration($baseDuration, $speedLevel);
            $capacity = $isClan ? $user->clanMembership->clan->warehouse_capacity : $user->warehouse_count;
            $used = $model::query()->where($ownerColumn, $ownerId)->where('structure_id', $targetId)->count();
            $this->require($used + $items->count() <= $capacity, 'В хранилище назначения недостаточно свободных мест.');
            $this->require($user->money >= $fee, 'Недостаточно монет для доставки.');
            $delivery = WarehouseDelivery::create([
                'user_id' => $user->id, 'clan_id' => $clanId, 'source_structure_id' => $sourceId, 'target_structure_id' => $targetId,
                'request_id' => $requestId, 'fee' => $fee, 'quantity' => array_sum(array_column($prices, 'count')),
                'duration_seconds' => $duration, 'speed_level' => $speedLevel,
                'arrives_at' => now()->addSeconds($duration),
            ]);
            foreach ($items as $entry) {
                $quantity = (int) $selection[$entry->id];
                $reservation = $entry->replicate();
                $reservation->structure_id = $targetId;
                $reservation->delivery_id = $delivery->id;
                $reservation->count = $quantity;
                $reservation->save();
                if ($quantity === (int) $entry->count) {
                    $entry->delete();
                } else {
                    $entry->count -= $quantity;
                    $entry->save();
                }
                if ($isClan) {
                    $this->log($delivery, $entry, ClanWarehouseAction::TAKE, $sourceId, $quantity);
                }
            }
            if ($fee > 0) {
                $user->money -= $fee;
                $user->save();
            }

            return $delivery;
        });
    }

    public function complete(WarehouseDelivery $delivery): bool
    {
        $user = User::query()->without('player')->findOrFail($delivery->user_id);

        return $this->mutex->run($user, [$delivery->source_structure_id, $delivery->target_structure_id], $delivery->clan_id, function () use ($delivery): bool {
            $delivery = WarehouseDelivery::query()->whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            if ($delivery->delivered_at !== null || $delivery->arrives_at->isFuture()) {
                return false;
            }
            $model = $delivery->clan_id !== null ? ClanWarehouse::class : Warehouse::class;
            $items = $model::query()->where('delivery_id', $delivery->id)->where('structure_id', $delivery->target_structure_id)
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($items as $entry) {
                $existing = $model::query()->where('structure_id', $delivery->target_structure_id)->where('item_id', $entry->item_id)
                    ->where($delivery->clan_id !== null ? 'clan_id' : 'user_id', $delivery->clan_id ?? $delivery->user_id)
                    ->whereNull('delivery_id')->orderBy('id')->lockForUpdate()->first();
                if ($existing) {
                    $existing->count += $entry->count;
                    $existing->save();
                    $entry->delete();
                } else {
                    $entry->delivery_id = null;
                    $entry->save();
                }
                if ($delivery->clan_id !== null) {
                    $this->log($delivery, $entry, ClanWarehouseAction::PUT, $delivery->target_structure_id, $entry->count);
                }
            }
            $delivery->delivered_at = now();
            $delivery->save();

            return true;
        });
    }

    public function completeDue(?User $viewer = null, ?int $structureId = null): int
    {
        $query = WarehouseDelivery::query()->whereNull('delivered_at')->where('arrives_at', '<=', now());
        if ($viewer !== null) {
            $this->scopeOwner($query, $viewer);
        }
        if ($structureId !== null) {
            $query->where(fn ($q) => $q->where('target_structure_id', $structureId)->orWhere('source_structure_id', $structureId));
        }
        $completed = 0;
        foreach ($query->orderBy('id')->limit(100)->get() as $delivery) {
            $completed += (int) $this->complete($delivery);
        }

        return $completed;
    }

    public function scopeOwner(Builder $query, User $user): Builder
    {
        $clanId = $user->clanMembership?->clan_id;

        return $query->where(function ($q) use ($user, $clanId): void {
            $q->where(fn ($personal) => $personal->whereNull('clan_id')->where('user_id', $user->id));
            if ($clanId !== null) {
                $q->orWhere('clan_id', $clanId);
            }
        });
    }

    private function log(WarehouseDelivery $delivery, $entry, ClanWarehouseAction $action, int $structureId, int $quantity): void
    {
        ClanWarehouseLog::create([
            'clan_id' => $delivery->clan_id, 'user_id' => $delivery->user_id, 'structure_id' => $structureId,
            'item_id' => $entry->item_id, 'action' => $action, 'count' => $quantity,
        ]);
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['delivery' => __($message)]);
        }
    }
}
