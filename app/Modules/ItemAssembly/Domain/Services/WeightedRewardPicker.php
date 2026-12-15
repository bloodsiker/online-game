<?php

declare(strict_types=1);

namespace App\Modules\ItemAssembly\Domain\Services;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Support\Collection;

/** Выбор одной награды сборки по весам (pivot.weight). */
final class WeightedRewardPicker
{
    /** @param Collection<int, ShareItem> $rewards непустой список с pivot.weight >= 1 */
    public static function pick(Collection $rewards): ShareItem
    {
        $roll = random_int(1, (int) $rewards->sum('pivot.weight'));
        foreach ($rewards as $candidate) {
            $roll -= (int) $candidate->pivot->weight;
            if ($roll <= 0) {
                return $candidate;
            }
        }

        return $rewards->last();
    }
}
