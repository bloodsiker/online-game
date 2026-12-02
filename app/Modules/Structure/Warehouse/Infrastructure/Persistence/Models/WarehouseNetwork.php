<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WarehouseNetwork extends Model
{
    protected $fillable = ['name'];

    public static function linkedWarehouses(Structure $source): Builder
    {
        return Structure::query()->where('type', $source->type)->where('is_active', true)
            ->whereNotNull('warehouse_network_id')->where('warehouse_network_id', $source->warehouse_network_id)
            ->whereKeyNot($source->id)->whereNotNull('location_id');
    }

    public static function assign(Structure $structure, ?string $name): void
    {
        $name = trim($name ?? '');
        $structure->warehouse_network_id = ($structure->isWarehouse() || $structure->isClanWarehouse()) && $name !== ''
            ? self::query()->firstOrCreate(['name' => $name])->id : null;
    }
}
