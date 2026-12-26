<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Player\Domain\DTO\StatModifier;
use App\Modules\Player\Domain\Services\StatModifierFactory;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\ItemEffectValueType;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Share\Domain\Enums\ShareItemType;

/** Модификаторы статов от надетой экипировки: статы вещей, заточка, камни, руны и урон оружия. */
final class PlayerEquipmentStatModifiers
{
    public function __construct(
        private readonly PlayerEquipmentLoader $equipmentLoader,
    ) {}

    /** @return StatModifier[] */
    public function collect(Player $player): array
    {
        $modifiers = [];
        $equip = $this->equipmentLoader->load($player);

        if (! $equip) {
            return $modifiers;
        }

        // All slots for armor/misc effects
        $allSlots = array_filter([
            ...$equip->jewelryItems(),
            $equip->handLeft, $equip->handRight,
            $equip->helmetSlot, $equip->shoulderSlot, $equip->forearmSlot,
            $equip->armorSlot, $equip->leggingSlot, $equip->chainArmorSlot,
            $equip->cloakSlot, $equip->shoesSlot, $equip->glovesSlot,
            $equip->beltFirstSlot, $equip->beltSecondSlot,
            $equip->bagFirstSlot, $equip->bagSecondSlot,
        ]);

        $armorSlots = ShareItemSlot::armorSlots();

        foreach ($allSlots as $item) {
            $source = 'equipment:'.$item->itemInfo->name;

            // Камень/руна с общим статом 'attack' усиливает урон только того
            // оружия, в котором физически стоит — не обе руки разом.
            $weaponSide = match ($item->id) {
                optional($equip->handLeft)->id => 'left',
                optional($equip->handRight)->id => 'right',
                default => null,
            };

            foreach ($item->itemInfo->stats as $stat) {
                $mappedStat = StatModifierFactory::mapStatType($stat->stat_type);

                if ($mappedStat !== null) {
                    $modifiers[] = new StatModifier(
                        stat: $mappedStat,
                        value: $stat->value,
                        isPercent: $stat->value_type === ItemEffectValueType::PERCENT,
                        source: $source,
                    );
                }
            }

            // Upgrade bonus: each +1 on an armor slot adds 5% to THIS item's own armor value
            // (flat, not percent — a percent modifier here would pool with every other
            // equipped armor piece's upgrade bonus onto the single shared 'armor' stat,
            // see PlayerStatService::applyModifiers(), making the total scale with slot count instead of gear).
            $upgradeLvl = $item->upgrade_lvl ?? 0;
            if ($upgradeLvl > 0 && in_array($item->itemInfo->slot, $armorSlots, true)) {
                $itemArmorFlat = 0.0;
                foreach ($item->itemInfo->stats as $stat) {
                    if ($stat->stat_type === ShareItemStatType::ARMOR && $stat->value_type !== ItemEffectValueType::PERCENT) {
                        $itemArmorFlat += $stat->value;
                    }
                }
                if ($itemArmorFlat > 0) {
                    $modifiers[] = new StatModifier(
                        stat: 'armor',
                        value: $itemArmorFlat * $upgradeLvl * 0.05,
                        isPercent: false,
                        source: sprintf('upgrade:+%d %s', $upgradeLvl, $item->itemInfo->name),
                    );
                }
            }

            // Gem bonuses from socketed gems
            foreach ($item->gems as $itemGem) {
                $gemStats = $itemGem->gemInfo->gem_stats ?? [];
                foreach ($gemStats as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    array_push($modifiers, ...StatModifierFactory::fromEquipmentEntry($entry, 'gem:'.$itemGem->gemInfo->name, $weaponSide));
                }
            }

            // Rune bonuses from imbued runes
            foreach ($item->runes as $itemRune) {
                foreach ($itemRune->stats as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    array_push($modifiers, ...StatModifierFactory::fromEquipmentEntry($entry, 'rune:'.$itemRune->runeInfo->name, $weaponSide));
                }
            }
        }

        // Weapon damage — flat modifiers that replace the zero base
        if ($equip->handLeft instanceof Item) {
            array_push($modifiers, ...$this->weaponDamage($equip->handLeft, 'left'));
        }

        if ($equip->handRight instanceof Item) {
            array_push($modifiers, ...$this->weaponDamage($equip->handRight, 'right'));
        }

        return $modifiers;
    }

    /**
     * Урон оружия в руке и бонус заточки: каждый +1 добавляет 5% собственного урона ЭТОГО оружия.
     * Бонус плоский — не умножает базовый урон игрока, камни, руны и плоские баффы.
     *
     * @param  'left'|'right'  $side
     * @return StatModifier[]
     */
    private function weaponDamage(Item $weapon, string $side): array
    {
        $modifiers = [];
        $source = 'equipment:'.$weapon->itemInfo->name;
        $weaponMinDamage = 0.0;
        $weaponMaxDamage = 0.0;

        foreach ($weapon->itemInfo->stats as $stat) {
            if ($stat->stat_type === ShareItemStatType::ATTACK_MIN) {
                $weaponMinDamage += $stat->value;
                $modifiers[] = new StatModifier($side.'_min_dmg', $stat->value, false, $source);
            } elseif ($stat->stat_type === ShareItemStatType::ATTACK_MAX) {
                $weaponMaxDamage += $stat->value;
                $modifiers[] = new StatModifier($side.'_max_dmg', $stat->value, false, $source);
            }
        }

        $upgradeLvl = $weapon->upgrade_lvl ?? 0;
        if ($upgradeLvl > 0) {
            $upgradeSource = sprintf('upgrade:+%d %s', $upgradeLvl, $weapon->itemInfo->name);
            $modifiers[] = new StatModifier($side.'_min_dmg', $weaponMinDamage * $upgradeLvl * 0.05, false, $upgradeSource);
            $modifiers[] = new StatModifier($side.'_max_dmg', $weaponMaxDamage * $upgradeLvl * 0.05, false, $upgradeSource);
            array_push($modifiers, ...$this->handUpgradeModifiers($weapon, $upgradeLvl, $upgradeSource));
        }

        return $modifiers;
    }

    /**
     * Заточка вещи в руке сверх физического урона: щит получает +5% за уровень к своей
     * броне и плоскому блоку, магическое оружие — к своему magic_attack. Бонус плоский,
     * считается только от собственных статов предмета (как у брони и оружия).
     *
     * @return StatModifier[]
     */
    private function handUpgradeModifiers(Item $item, int $upgradeLvl, string $source): array
    {
        $isShield = $item->itemInfo->type === ShareItemType::SHIELD;
        $scaled = $isShield
            ? [ShareItemStatType::ARMOR->value => 'armor', ShareItemStatType::BLOCK_FLAT->value => 'block_flat']
            : [ShareItemStatType::MAGIC_ATTACK->value => 'magic_attack'];

        $totals = [];
        foreach ($item->itemInfo->stats as $stat) {
            $key = $scaled[$stat->stat_type->value] ?? null;
            if ($key === null || $stat->value_type === ItemEffectValueType::PERCENT) {
                continue;
            }
            $totals[$key] = ($totals[$key] ?? 0.0) + (float) $stat->value;
        }

        $modifiers = [];
        foreach ($totals as $key => $value) {
            if ($value > 0) {
                $modifiers[] = new StatModifier($key, $value * $upgradeLvl * 0.05, false, $source);
            }
        }

        return $modifiers;
    }
}
