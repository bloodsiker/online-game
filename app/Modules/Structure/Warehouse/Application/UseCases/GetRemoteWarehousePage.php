<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\UseCases;

use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ClanWarehouseItemTooltipStrategy;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use App\Modules\Structure\Warehouse\Presentation\Services\WarehousePagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final class GetRemoteWarehousePage
{
    public function __construct(
        private readonly GetTakePage $getTakePage,
        private readonly WarehousePagePresenter $presenter,
        private readonly ItemTooltipCollector $collector,
    ) {}

    public function execute(User $user, Structure $source, ?int $targetId): array
    {
        abort_unless($source->is_active && (int) $source->location_id === (int) $user->location_id, 403);
        abort_unless($source->isWarehouse() || $source->isClanWarehouse(), 404);
        abort_unless($source->warehouse_network_id !== null, 404);
        $targets = WarehouseNetwork::linkedWarehouses($source);
        $target = $targetId ? $targets->findOrFail($targetId) : $targets->orderBy('id')->firstOrFail();

        if ($source->isClanWarehouse()) {
            $membership = $user->clanMembership;
            abort_unless($membership, 403, __('Вы не состоите в клане.'));
            $clan = $membership->clan;
            abort_unless($clan->hasPaidTax(), 403, __('Клановое хранилище заблокировано до оплаты ежемесячного налога.'));
            $items = ClanWarehouse::query()->with(['item.itemInfo', 'item.treasureHunt.targetMap', 'depositor'])
                ->where('clan_id', $clan->id)->where('structure_id', $target->id)->whereNull('delivery_id')->orderBy('id')->get();
            $this->collector->collectFrom(new ClanWarehouseItemTooltipStrategy($items));
            $content = $this->presenter->clan($target, $clan, 'take', $items, ClanWarehouse::query()->where('clan_id', $clan->id)->where('structure_id', $target->id)->count(), $this->collector->all());
        } else {
            $content = $this->presenter->personal($this->getTakePage->execute($user, $target), 'take');
        }

        $page = $this->presenter->remote($source, $target, $content);
        $page['canDeliver'] = ! $source->isClanWarehouse() || (
            $membership->role?->hasPermission(ClanPermission::WITHDRAW_ITEMS)
            && $membership->role?->hasPermission(ClanPermission::DEPOSIT)
        );

        return $page;
    }
}
