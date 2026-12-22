<?php

declare(strict_types=1);

namespace App\Modules\Player\Domain\Services;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Share\Domain\Enums\ShareItemType;

/**
 * Стихии игрока из надетых вещей.
 * Атака хранится по рукам: удар оружием получает стихию только этого оружия. Общая стихия игрока
 * (магия, страница героя, удары без руки) — у оружия с большим значением, при равенстве — левая рука.
 * Сопротивления — сумма по частям доспеха и щиту (ShareItemType::elementResistTypes()).
 */
final class PlayerElementSheet
{
    /** @param iterable<Item|null> $armor надетые части доспеха (щит берётся из рук) */
    public function apply(StatSheet $sheet, ?Item $leftHand, ?Item $rightHand, iterable $armor): void
    {
        $hands = [];
        foreach (['left' => $leftHand, 'right' => $rightHand] as $side => $item) {
            if ($item?->itemInfo?->type === ShareItemType::WEAPON && $item->element !== null && $item->element_value > 0) {
                $hands[$side] = ['element' => $item->element, 'power' => (int) $item->element_value];
            }
        }
        $sheet->elementByHand = $hands;

        $main = null;
        foreach ($hands as $hand) {
            if ($main === null || $hand['power'] > $main['power']) {
                $main = $hand;
            }
        }
        $sheet->elementAttack = $main['element'] ?? null;
        $sheet->elementPower = $main['power'] ?? 0;

        $resists = [];
        foreach ([$leftHand, $rightHand, ...$armor] as $item) {
            if (! $item instanceof Item || ! in_array($item->itemInfo?->type, ShareItemType::elementResistTypes(), true)) {
                continue;
            }
            foreach ($item->elementResists as $resist) {
                $key = $resist->element->value;
                $resists[$key] = ($resists[$key] ?? 0) + (int) $resist->value;
            }
        }
        $sheet->elementResists = $resists;
    }
}
