<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\Services;

use Illuminate\Validation\ValidationException;

final class WarehouseDeliveryFee
{
    /** @param iterable<array{price: int, count: int}> $items */
    public static function calculate(iterable $items): int
    {
        $total = 0;
        foreach ($items as $item) {
            $price = max(0, $item['price']);
            $count = $item['count'];
            if ($count < 1 || ($price > 0 && $count > intdiv(PHP_INT_MAX - $total, $price))) {
                throw ValidationException::withMessages(['items' => __('Недопустимое количество предметов.')]);
            }
            $total += $price * $count;
        }

        return intdiv($total, 10) + ($total % 10 > 0 ? 1 : 0);
    }
}
