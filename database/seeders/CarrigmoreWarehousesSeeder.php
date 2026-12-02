<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class CarrigmoreWarehousesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            Location::query()->lockForUpdate()->findOrFail(1615);
            foreach ([
                Structure::TYPE_WAREHOUSE => 'Личные хранилища городов',
                Structure::TYPE_CLAN_WAREHOUSE => 'Клановые хранилища городов',
            ] as $type => $networkName) {
                $source = Structure::query()->where('location_id', 47)->where('type', $type)
                    ->orderBy('id')->lockForUpdate()->firstOrFail();
                if ($source->warehouse_network_id === null) {
                    $source->warehouse_network_id = WarehouseNetwork::query()->firstOrCreate(['name' => $networkName])->id;
                    $source->save();
                }

                $target = Structure::query()->where('location_id', 1615)->where('type', $type)->first();
                if ($target === null) {
                    $target = Structure::query()->where('location_id', 1629)->where('type', $type)
                        ->where('warehouse_network_id', $source->warehouse_network_id)->first();
                }
                if ($target === null) {
                    $target = $source->replicate();
                    $target->npc_id = null;
                    $target->dungeon_id = null;
                }
                $target->location_id = 1615;
                $target->warehouse_network_id = $source->warehouse_network_id;
                $target->is_active = true;
                $target->save();
                $actions = $source->actions()->get()->mapWithKeys(static fn ($action): array => [
                    $action->id => ['is_active' => (bool) $action->pivot->is_active],
                ])->all();
                $target->actions()->syncWithoutDetaching($actions);

                $this->command?->info($target->name.' #'.$target->id.': локация 1615, связано с #'.$source->id.'.');
            }
        });
    }
}
