<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemElementResist;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Вплавление камня стихии (+5 с шансом, камень и золото тратятся всегда) и сброс стихии предмета.
 * Оружие несёт одну стихию в самом предмете, части доспеха и щит — сопротивления в item_element_resists.
 */
final readonly class ElementInfusionService
{
    public function __construct(private RandomizerInterface $random) {}

    /** @return array{success: bool, message: string} */
    public function infuse(User $user, Backpack $itemSlot, Backpack $stoneSlot): array
    {
        $item = $itemSlot->item;
        $stone = $stoneSlot->item->itemInfo;
        if ($stone->type !== ShareItemType::ELEMENT_STONE || $stone->element === null) {
            return ['success' => false, 'message' => __('Это не камень стихии.')];
        }

        $type = $item->itemInfo->type;
        $cap = ElementInfusionRules::capFor($type);
        if ($cap === 0) {
            return ['success' => false, 'message' => __('В этот предмет стихию вплавить нельзя.')];
        }

        $isWeapon = $type === ShareItemType::WEAPON;
        if ($isWeapon && $item->element !== null && $item->element !== $stone->element) {
            return ['success' => false, 'message' => __('У оружия уже стихия :element. Сбросьте её у кузнеца.', ['element' => $item->element->label()])];
        }

        $current = $isWeapon ? (int) $item->element_value : (int) $item->elementResists()->sum('value');
        if ($current >= $cap) {
            return ['success' => false, 'message' => __('Достигнут предел стихии (:cap).', ['cap' => $cap])];
        }

        $cost = ElementInfusionRules::infuseCost($current);
        if ($user->money < $cost) {
            return ['success' => false, 'message' => __('Недостаточно монет. Нужно: :cost', ['cost' => $cost])];
        }

        $user->money -= $cost;
        $user->save();
        $this->consumeOne($stoneSlot);

        $chance = ElementInfusionRules::chance($current, $cap);
        if (! $this->random->chance((float) $chance)) {
            return ['success' => false, 'message' => __('Камень рассыпался, стихия не изменилась (шанс был :chance%).', ['chance' => $chance])];
        }

        if ($isWeapon) {
            $item->element = $stone->element;
            $item->element_value = $current + ElementInfusionRules::STEP;
            $item->save();
            $value = $item->element_value;
        } else {
            $resist = ItemElementResist::query()->firstOrNew(['item_id' => $item->id, 'element' => $stone->element->value]);
            $resist->value = (int) $resist->value + ElementInfusionRules::STEP;
            $resist->save();
            $value = $current + ElementInfusionRules::STEP;
        }

        return ['success' => true, 'message' => __('Стихия :element вплавлена: :value из :cap.', [
            'element' => $stone->element->label(), 'value' => $value, 'cap' => $cap,
        ])];
    }

    /** @return array{success: bool, message: string} */
    public function reset(User $user, Item $item): array
    {
        $total = (int) $item->element_value + (int) $item->elementResists()->sum('value');
        if ($total === 0) {
            return ['success' => false, 'message' => __('На предмете нет стихии.')];
        }

        $cost = ElementInfusionRules::resetCost($total);
        if ($user->money < $cost) {
            return ['success' => false, 'message' => __('Недостаточно монет. Нужно: :cost', ['cost' => $cost])];
        }

        $user->money -= $cost;
        $user->save();
        $item->element = null;
        $item->element_value = 0;
        $item->save();
        $item->elementResists()->delete();

        return ['success' => true, 'message' => __('Стихия сброшена.')];
    }

    private function consumeOne(Backpack $slot): void
    {
        if ($slot->count > 1) {
            $slot->count -= 1;
            $slot->save();

            return;
        }
        $slot->delete();
        $slot->item->delete();
    }
}
