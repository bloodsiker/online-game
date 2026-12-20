<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Domain\Services;

use InvalidArgumentException;

/** Случайно раздаёт ключи печатям: при каждом входе своя привязка, чтобы её нельзя было запомнить. */
final class MechanismAssignment
{
    /**
     * @param  list<int>  $slotIds
     * @param  list<int>  $keyShareItemIds
     * @return array<int, int> печать => ключ
     */
    public function assign(array $slotIds, array $keyShareItemIds): array
    {
        if ($slotIds === [] || count($slotIds) !== count($keyShareItemIds)) {
            throw new InvalidArgumentException('Число печатей и ключей должно совпадать.');
        }

        $keys = array_values($keyShareItemIds);
        for ($i = count($keys) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
        }

        return array_combine(array_values($slotIds), $keys);
    }
}
