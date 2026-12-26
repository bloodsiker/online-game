<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Domain\Services\ItemRequirementService;
use App\Modules\Player\Application\Services\HotbarService;
use App\Modules\Player\Application\Services\PlayerInjuryService;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerArtifact;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerInjury;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSouvenir;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Надевание и снятие вещей: слоты, руки (двуручное, щит, инструменты, два магических оружия), травмы, панель быстрого доступа.
 * Выделено из ItemService — там остались подбор, передача, выброс и сундуки.
 */
final class ItemEquipService
{
    public function __construct(
        private readonly HotbarService $hotbarService,
        private readonly PlayerInjuryService $injuryService,
        private readonly ItemRequirementService $requirementService,
    ) {}

    public function equip(User $user, int $itemId): ?string
    {
        $backpackItem = Backpack::where('item_id', $itemId)
            ->where('user_id', $user->id)
            ->first();

        if (! $backpackItem || $backpackItem->equipped === 1) {
            return null;
        }

        $shareItem = $backpackItem->item->itemInfo;
        if ($shareItem->slot === ShareItemSlot::HAND) {
            $handError = $this->handAvailabilityError($user, $shareItem, $backpackItem);
            if ($handError !== null) {
                return $handError;
            }
        }

        $error = $this->requirementService->check($user->player, $shareItem);
        if ($error) {
            return $error;
        }

        $typeItem = $shareItem->type;
        $itemId = $backpackItem->item->id;

        if ($typeItem === ShareItemType::SOUVENIR) {
            $alreadyEquipped = PlayerSouvenir::where('player_id', $user->player->id)
                ->where('share_item_id', $shareItem->id)
                ->exists();
            if ($alreadyEquipped) {
                return __('У вас уже надет этот сувенир.');
            }

            PlayerSouvenir::create([
                'player_id' => $user->player->id,
                'share_item_id' => $shareItem->id,
                'item_id' => $itemId,
            ]);
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        if ($typeItem === ShareItemType::ARTIFACT) {
            $alreadyEquipped = PlayerArtifact::where('player_id', $user->player->id)
                ->where('share_item_id', $shareItem->id)
                ->exists();
            if ($alreadyEquipped) {
                return __('У вас уже надет артефакт этого типа.');
            }

            PlayerArtifact::create([
                'player_id' => $user->player->id,
                'share_item_id' => $shareItem->id,
                'item_id' => $itemId,
            ]);
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        $playerEquip = $user->player->playerEquip;
        $injuriesBySlot = $this->injuryService->activeByEquipmentColumn($user->player);
        $slot = $shareItem->slot;

        if ($slot === ShareItemSlot::HAND) {
            $leftInjury = $injuriesBySlot->get('hand_left');
            $rightInjury = $injuriesBySlot->get('hand_right');

            if ($typeItem === ShareItemType::TOOL
                && ($playerEquip->handLeft?->itemInfo?->type === ShareItemType::TOOL
                    || $playerEquip->handRight?->itemInfo?->type === ShareItemType::TOOL)) {
                return __('В руках уже находится инструмент.');
            }

            if ($playerEquip->handLeft?->itemInfo?->is_two_hand) {
                return __('Слот занят двуручным оружием');
            }

            // Два магических оружия одного вида (сфера+сфера, фолиант+фолиант — любой редкости и комплекта)
            // складывали бы крит/силу магии вдвое; разрешены только разные: фолиант + сфера.
            $magicSkillId = in_array((int) $shareItem->skill_id, Skill::MAGIC_WEAPON_SKILL_IDS, true) ? (int) $shareItem->skill_id : null;
            if ($magicSkillId !== null) {
                foreach ([$playerEquip->handLeft, $playerEquip->handRight] as $held) {
                    if ($held !== null && (int) $held->id !== $itemId && (int) $held->itemInfo?->skill_id === $magicSkillId) {
                        return __('Нельзя держать в руках два магических оружия одного вида.');
                    }
                }
            }

            if ($shareItem->is_two_hand) {
                if ($leftInjury !== null || $rightInjury !== null) {
                    return $this->injuryEquipError($leftInjury ?? $rightInjury);
                }

                if ($playerEquip->hand_left || $playerEquip->hand_right) {
                    return __('Нужны обе свободные руки');
                }

                $playerEquip->hand_left = $itemId;
                $playerEquip->save();
                $backpackItem->equipped = 1;
                $backpackItem->save();

                return null;
            }

            if (in_array($typeItem, [ShareItemType::TOOL, ShareItemType::WEAPON], true)
                && ($playerEquip->hand_left || $leftInjury !== null)
                && ($playerEquip->hand_right || $rightInjury !== null)) {
                if ($leftInjury !== null || $rightInjury !== null) {
                    return $this->injuryEquipError($leftInjury ?? $rightInjury);
                }

                return __('Слот занят');
            }
            if ($typeItem === ShareItemType::SHIELD && $rightInjury !== null) {
                return $this->injuryEquipError($rightInjury);
            }
            if ($typeItem === ShareItemType::SHIELD && $playerEquip->hand_right) {
                return __('Слот занят');
            }

            if ($typeItem === ShareItemType::TOOL && ! $playerEquip->hand_left && $leftInjury === null) {
                $playerEquip->hand_left = $itemId;
            } elseif ($typeItem === ShareItemType::TOOL && ! $playerEquip->hand_right && $rightInjury === null) {
                $playerEquip->hand_right = $itemId;
            } elseif (! $playerEquip->hand_left && $leftInjury === null && $typeItem === ShareItemType::WEAPON) {
                $playerEquip->hand_left = $itemId;
            } elseif (! $playerEquip->hand_right && $rightInjury === null && $playerEquip->hand_left !== $itemId
                && in_array($typeItem, [ShareItemType::WEAPON, ShareItemType::SHIELD], true)) {
                $playerEquip->hand_right = $itemId;
            } else {
                return $this->injuryEquipError($leftInjury ?? $rightInjury);
            }

            $playerEquip->save();
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        if (in_array($slot, ShareItemSlot::armorSlots(), true)) {
            $slotName = $slot->value;
            if ($injury = $injuriesBySlot->get($slotName)) {
                return $this->injuryEquipError($injury);
            }
            if ($playerEquip->$slotName) {
                return __('Слот занят');
            }
            $playerEquip->$slotName = $itemId;
            $playerEquip->save();
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        if ($slot === ShareItemSlot::BELT && $typeItem === ShareItemType::BELT) {
            if (! $playerEquip->belt_first) {
                $playerEquip->belt_first = $itemId;
            } elseif (! $playerEquip->belt_second) {
                $playerEquip->belt_second = $itemId;
            } else {
                return __('Слоты для пояса заняты');
            }
            $playerEquip->save();
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        if ($slot === ShareItemSlot::BAG && $typeItem === ShareItemType::BAG) {
            if (! $playerEquip->bag_first) {
                $playerEquip->bag_first = $itemId;
            } elseif (! $playerEquip->bag_second) {
                $playerEquip->bag_second = $itemId;
            } else {
                return __('Слоты для сумки заняты');
            }
            $playerEquip->save();
            $backpackItem->equipped = 1;
            $backpackItem->save();

            return null;
        }

        if ($slot !== null && $slot->isJewelry()) {
            foreach ($slot->jewelryColumns() as $column) {
                if (! $playerEquip->$column) {
                    $playerEquip->$column = $itemId;
                    $playerEquip->save();
                    $backpackItem->equipped = 1;
                    $backpackItem->save();

                    return null;
                }
            }

            return __('Все слоты для «:slot» заняты.', ['slot' => mb_strtolower($slot->label())]);
        }

        return null;
    }

    private function handAvailabilityError(User $user, ShareItem $shareItem): ?string
    {
        $equipment = $user->player->playerEquip;
        $injuries = $this->injuryService->activeByEquipmentColumn($user->player);
        $leftOccupied = $equipment->handLeft !== null || $injuries->get('hand_left') !== null;
        $rightOccupied = $equipment->handRight !== null || $injuries->get('hand_right') !== null;
        $type = $shareItem->type;

        if ($type === ShareItemType::TOOL
            && ($equipment->handLeft?->itemInfo?->type === ShareItemType::TOOL
                || $equipment->handRight?->itemInfo?->type === ShareItemType::TOOL)) {
            return __('В руках уже находится инструмент.');
        }

        if ($equipment->handLeft?->itemInfo?->is_two_hand) {
            return __('Слот занят двуручным оружием');
        }

        // Рука под бинтом тоже «занята», но игроку нужно сказать именно про травму, а не «Слот занят».
        $handInjury = $injuries->get('hand_left') ?? $injuries->get('hand_right');

        if ($shareItem->is_two_hand && ($leftOccupied || $rightOccupied)) {
            return $handInjury !== null ? $this->injuryEquipError($handInjury) : __('Нужны обе свободные руки');
        }

        if (in_array($type, [ShareItemType::TOOL, ShareItemType::WEAPON], true) && $leftOccupied && $rightOccupied) {
            return $handInjury !== null ? $this->injuryEquipError($handInjury) : __('Слот занят');
        }

        if ($type === ShareItemType::SHIELD && $rightOccupied) {
            $rightInjury = $injuries->get('hand_right');

            return $rightInjury !== null ? $this->injuryEquipError($rightInjury) : __('Слот занят');
        }

        return null;
    }

    private function injuryEquipError(?PlayerInjury $injury): string
    {
        if ($injury === null) {
            return __('Нет свободного слота для этого предмета.');
        }

        return sprintf(
            __('Нельзя надеть предмет: травмирована часть тела «%s», бинт ещё действует.'),
            mb_strtolower($injury->body_part->label()),
        );
    }

    public function unequip(User $user, int $itemId): void
    {
        $backpackItem = Backpack::where('item_id', $itemId)
            ->where('user_id', $user->id)
            ->first();

        if (! $backpackItem || $backpackItem->equipped === 0) {
            return;
        }

        $shareItem = $backpackItem->item->itemInfo;
        $itemId = $backpackItem->item->id;

        if ($shareItem->type === ShareItemType::SOUVENIR) {
            PlayerSouvenir::where('player_id', $user->player->id)
                ->where('item_id', $itemId)
                ->delete();
            $backpackItem->equipped = 0;
            $backpackItem->save();

            return;
        }

        if ($shareItem->type === ShareItemType::ARTIFACT) {
            PlayerArtifact::where('player_id', $user->player->id)
                ->where('item_id', $itemId)
                ->delete();
            $backpackItem->equipped = 0;
            $backpackItem->save();

            return;
        }

        $playerEquip = $user->player->playerEquip;
        $slot = $shareItem->slot;

        if ($slot === ShareItemSlot::HAND) {
            if ($playerEquip->hand_left === $itemId) {
                $playerEquip->hand_left = null;
            } elseif ($playerEquip->hand_right === $itemId) {
                $playerEquip->hand_right = null;
            }
            $playerEquip->save();
            $backpackItem->equipped = 0;
            $backpackItem->save();

            return;
        }

        if (in_array($slot, ShareItemSlot::armorSlots(), true)) {
            $slotName = $slot->value;
            if ($itemId === $playerEquip->$slotName) {
                $playerEquip->$slotName = null;
                $playerEquip->save();
                $backpackItem->equipped = 0;
                $backpackItem->save();
            }

            return;
        }

        if ($slot === ShareItemSlot::BELT) {
            if ($playerEquip->belt_first === $itemId) {
                $playerEquip->belt_first = null;
            } elseif ($playerEquip->belt_second === $itemId) {
                $playerEquip->belt_second = null;
            }
            $playerEquip->save();
            $backpackItem->equipped = 0;
            $backpackItem->save();
            $this->hotbarService->trimExcessSlots($user->player);

            return;
        }

        if ($slot === ShareItemSlot::BAG) {
            if ($playerEquip->bag_first === $itemId) {
                $playerEquip->bag_first = null;
            } elseif ($playerEquip->bag_second === $itemId) {
                $playerEquip->bag_second = null;
            }
            $playerEquip->save();
            $backpackItem->equipped = 0;
            $backpackItem->save();
        }

        if ($slot !== null && $slot->isJewelry()) {
            foreach ($slot->jewelryColumns() as $column) {
                if ($itemId === $playerEquip->$column) {
                    $playerEquip->$column = null;
                    $playerEquip->save();
                    $backpackItem->equipped = 0;
                    $backpackItem->save();

                    return;
                }
            }
        }
    }
}
