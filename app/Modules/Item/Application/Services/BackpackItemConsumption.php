<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;

/** Списание использованного предмета из рюкзака: заряд, штука из стопки или несколько штук сразу. */
final class BackpackItemConsumption
{
    /**
     * Одно использование: у многоразовых предметов тратится заряд, иначе — штука из стопки.
     *
     * @return array{removed: bool, count: int}
     */
    public function consumeOne(Backpack $backpack): array
    {
        $item = $backpack->item;
        $configuredUses = max(0, (int) $item->itemInfo->count_use);

        if ($configuredUses > 0) {
            $currentUses = (int) $item->count_use > 0
                ? (int) $item->count_use
                : $configuredUses;
            $item->count_use = $currentUses - 1;

            if ($item->count_use > 0) {
                $item->save();

                return ['removed' => false, 'count' => (int) $item->count_use];
            }

            if ($backpack->count > 1) {
                $backpack->decrement('count');
                $item->count_use = $configuredUses;
                $item->save();

                return ['removed' => false, 'count' => $configuredUses];
            }

            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        if ($backpack->count <= 1) {
            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        $backpack->decrement('count');

        return ['removed' => false, 'count' => (int) $backpack->count];
    }

    /**
     * Списание нескольких штук стакающегося предмета за одно использование (Eternum).
     *
     * @return array{removed: bool, count: int}
     */
    public function consumeStack(Backpack $backpack, int $quantity): array
    {
        if ((int) $backpack->count <= $quantity) {
            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        $backpack->decrement('count', $quantity);

        return ['removed' => false, 'count' => (int) $backpack->count];
    }
}
