<?php

declare(strict_types=1);

namespace App\Modules\Clan\Application\UseCases;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;

final class GetClanWarehouseContents
{
    public function execute(Clan $clan): array
    {
        if (! $clan->hasPaidTax()) {
            return ['message' => __('clan.warehouse_tax_required'), 'items' => collect()];
        }

        return [
            'message' => null,
            'items' => ClanWarehouse::query()
                ->where('clan_id', $clan->id)
                ->whereNull('delivery_id')
                ->whereHas('structure', fn ($query) => $query->where('type', Structure::TYPE_CLAN_WAREHOUSE))
                ->whereHas('item.itemInfo')
                ->with([
                    'item.itemInfo', 'item.treasureHunt.targetMap', 'structure.location.map',
                    'depositor' => fn ($query) => $query->without('player')->select('id', 'name'),
                ])
                ->orderBy('structure_id')->orderBy('id')->get(),
        ];
    }
}
