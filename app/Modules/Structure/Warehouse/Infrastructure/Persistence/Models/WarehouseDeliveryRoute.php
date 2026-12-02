<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Database\Eloquent\Model;

class WarehouseDeliveryRoute extends Model
{
    protected $guarded = ['id'];

    public static function minutesBetween(Structure $first, Structure $second): ?int
    {
        [$a, $b] = self::orderedIds((int) $first->id, (int) $second->id);

        return self::query()->where('structure_a_id', $a)->where('structure_b_id', $b)->value('base_duration_minutes');
    }

    public static function setMinutes(Structure $first, Structure $second, int $minutes): void
    {
        [$a, $b] = self::orderedIds((int) $first->id, (int) $second->id);
        self::query()->updateOrCreate(
            ['structure_a_id' => $a, 'structure_b_id' => $b],
            ['base_duration_minutes' => $minutes],
        );
    }

    private static function orderedIds(int $a, int $b): array
    {
        return $a <= $b ? [$a, $b] : [$b, $a];
    }
}
