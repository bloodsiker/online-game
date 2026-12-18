<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemRune;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneRarity;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneTarget;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class RuneService
{
    /** Сколько рунных слотов можно открыть в предмете этого типа (0 — руны в него не вставляются). */
    public static function maxSlotsFor(?ShareItemType $type): int
    {
        return $type === null ? 0 : max(0, (int) (config('game.runes.slots')[$type->value] ?? 0));
    }

    /** @return list<string> типы предметов, в которые вообще можно вставлять руны */
    public static function imbueableTypes(): array
    {
        return array_keys(array_filter(config('game.runes.slots', []), fn (mixed $slots): bool => (int) $slots > 0));
    }

    /** Мест рюкзака от «Руны вместимости» этой редкости. */
    public static function bagSlotBonus(?RuneRarity $rarity): int
    {
        return (int) (config('game.runes.bag_slot_bonus')[$rarity?->value ?? 'common'] ?? 0);
    }

    /**
     * Stat pool with base value ranges.
     * 'type' maps to PlayerStatService::modifiersFromEntry() keys.
     */
    private const STAT_POOL = [
        'attack' => ['min' => 3,  'max' => 8],
        'armor' => ['min' => 5,  'max' => 12],
        'hp_max' => ['min' => 20, 'max' => 50],
        'mp_max' => ['min' => 15, 'max' => 35],
        'strength' => ['min' => 2,  'max' => 5],
        'agility' => ['min' => 2,  'max' => 5],
        'intelligence' => ['min' => 2,  'max' => 5],
        'critical' => ['min' => 1,  'max' => 4],
        'dodge' => ['min' => 1,  'max' => 4],
    ];

    public function imbue(
        User $user,
        Item $item,
        Backpack $runeSlot,
        int $slotIndex,
        bool $riskMode,
    ): array {
        $runeInfo = $runeSlot->item->itemInfo;

        if ($runeInfo->type !== ShareItemType::RUNE) {
            return ['success' => false, 'message' => 'Выбранный предмет не является руной.'];
        }

        $target = $runeInfo->rune_target ?? RuneTarget::EQUIPMENT;
        if (! $target->accepts($item->itemInfo->type)) {
            return ['success' => false, 'message' => 'Эта руна не подходит для этого предмета.'];
        }

        if ($slotIndex < 0 || $slotIndex >= $item->rune_slot_count) {
            return ['success' => false, 'message' => 'Неверный номер рунного слота.'];
        }

        $alreadyFilled = ItemRune::where('item_id', $item->id)
            ->where('slot_index', $slotIndex)
            ->exists();

        if ($alreadyFilled) {
            return ['success' => false, 'message' => 'Рунный слот уже занят. Сначала удалите руну.'];
        }

        /** @var RuneRarity $rarity */
        $rarity = $runeInfo->rune_rarity;

        if ($target->isFixed()) {
            $riskMode = false;
        }

        if ($riskMode && $rarity->riskFailChance() > 0) {
            $roll = random_int(1, 100);
            if ($roll <= $rarity->riskFailChance()) {
                $this->consumeFromBackpack($runeSlot);

                return [
                    'success' => false,
                    'message' => sprintf('Вплавление провалилось! Руна «%s» уничтожена.', $runeInfo->name),
                    'destroyed' => true,
                ];
            }
        }

        $stats = $target->isFixed() ? $this->fixedStats($runeInfo) : $this->rollStats($runeInfo, $riskMode);
        $passive = $target->isFixed() ? null : $this->rollPassive($rarity);

        $this->consumeFromBackpack($runeSlot);

        ItemRune::create([
            'item_id' => $item->id,
            'slot_index' => $slotIndex,
            'share_item_id' => $runeInfo->id,
            'stats' => $stats,
            'passive_skill' => $passive,
            'reroll_count' => 0,
        ]);

        $passiveNote = $passive
            ? sprintf(' Пассивка: %s', $passive['description'])
            : '';

        return [
            'success' => true,
            'message' => sprintf('Руна «%s» вплавлена в слот %d.%s', $runeInfo->name, $slotIndex + 1, $passiveNote),
        ];
    }

    public function removeRune(Item $item, int $slotIndex): array
    {
        $itemRune = ItemRune::where('item_id', $item->id)
            ->where('slot_index', $slotIndex)
            ->first();

        if (! $itemRune instanceof ItemRune) {
            return ['success' => false, 'message' => 'Рунный слот пуст.'];
        }

        $runeName = $itemRune->runeInfo->name;
        $itemRune->delete();

        return ['success' => true, 'message' => sprintf('Руна «%s» удалена. Руна уничтожена.', $runeName)];
    }

    public function reroll(User $user, Item $item, int $slotIndex, array $lockedIndices = []): array
    {
        $itemRune = ItemRune::where('item_id', $item->id)
            ->where('slot_index', $slotIndex)
            ->first();

        if (! $itemRune instanceof ItemRune) {
            return ['success' => false, 'message' => 'Рунный слот пуст.'];
        }

        if (($itemRune->runeInfo->rune_target ?? RuneTarget::EQUIPMENT)->isFixed()) {
            return ['success' => false, 'message' => 'У этой руны фиксированный бонус — перебрасывать нечего.'];
        }

        /** @var RuneRarity $rarity */
        $rarity = $itemRune->runeInfo->rune_rarity;
        $baseCost = $rarity->rerollBaseCost();
        $cost = (int) round($baseCost * pow($itemRune->reroll_count + 1, 1.5));
        $cost += count($lockedIndices) * (int) round($baseCost * 0.5);

        if ($user->money < $cost) {
            return ['success' => false, 'message' => sprintf('Недостаточно золота. Нужно: %d', $cost)];
        }

        $oldStats = $itemRune->stats;

        // Типы залоченных статов не должны повторно выпасть в незалоченных слотах.
        $lockedTypes = [];
        foreach ($lockedIndices as $idx) {
            if (isset($oldStats[$idx]['type'])) {
                $lockedTypes[] = $oldStats[$idx]['type'];
            }
        }

        $newStats = $this->rollStats($itemRune->runeInfo, false, $lockedTypes);

        $merged = [];
        foreach ($newStats as $i => $newStat) {
            if (in_array($i, $lockedIndices, true) && isset($oldStats[$i])) {
                $merged[] = array_merge($oldStats[$i], ['locked' => true]);
            } else {
                $merged[] = array_merge($newStat, ['locked' => false]);
            }
        }

        foreach ($oldStats as $i => $oldStat) {
            if ($i >= count($newStats) && in_array($i, $lockedIndices, true)) {
                $merged[$i] = array_merge($oldStat, ['locked' => true]);
            }
        }

        $user->money -= $cost;
        $user->save();

        $itemRune->stats = $merged;
        $itemRune->reroll_count += 1;
        $itemRune->save();

        return [
            'success' => true,
            'message' => sprintf('Статы руны перебросаны. Потрачено: %d золота.', $cost),
            'cost' => $cost,
        ];
    }

    public function openSlot(Item $item, Backpack $keySlot): array
    {
        if ($item->rune_slot_count >= self::maxSlotsFor($item->itemInfo->type)) {
            return ['success' => false, 'message' => 'Достигнуто максимальное количество рунных слотов.'];
        }

        if ($keySlot->item->itemInfo->type !== ShareItemType::RUNE_KEY) {
            return ['success' => false, 'message' => 'Выбранный предмет не является рунным ключом.'];
        }

        $this->consumeFromBackpack($keySlot);

        $item->rune_slot_count += 1;
        $item->save();

        return [
            'success' => true,
            'message' => sprintf('Рунный слот открыт. Теперь у предмета %d слот(а/ов).', $item->rune_slot_count),
        ];
    }

    public function nextRerollCost(ItemRune $itemRune, int $lockedCount = 0): int
    {
        $rarity = $itemRune->runeInfo->rune_rarity;
        $baseCost = $rarity->rerollBaseCost();
        $cost = (int) round($baseCost * pow($itemRune->reroll_count + 1, 1.5));
        $cost += $lockedCount * (int) round($baseCost * 0.5);

        return $cost;
    }

    /**
     * @param  string[]  $excludeTypes  Типы статов, которые нельзя катать повторно
     *                                  (уже зафиксированы залоченными слотами при реролле).
     */
    private function rollStats(ShareItem $runeInfo, bool $riskMode, array $excludeTypes = []): array
    {
        /** @var RuneRarity $rarity */
        $rarity = $runeInfo->rune_rarity;
        $mult = $rarity->multiplier();

        $rangeLow = $riskMode ? 0.75 : 0.0;

        $pool = $runeInfo->rune_stat_pool ?? array_keys(self::STAT_POOL);
        $pool = array_values(array_diff($pool, $excludeTypes));

        [$min, $max] = $rarity->statCount();
        $count = random_int($min, $max);
        $count = min($count, count($pool));

        $keys = $pool;
        shuffle($keys);
        $selected = array_slice($keys, 0, $count);

        $stats = [];
        foreach ($selected as $statType) {
            $def = self::STAT_POOL[$statType] ?? ['min' => 1, 'max' => 5];
            $rawMin = (int) round($def['min'] * $mult);
            $rawMax = (int) round($def['max'] * $mult);
            $effMin = (int) round($rawMin + ($rawMax - $rawMin) * $rangeLow);
            $value = random_int(max(1, $effMin), max(1, $rawMax));

            $stats[] = [
                'type' => $statType,
                'value' => $value,
                'is_percent' => false,
                'locked' => false,
            ];
        }

        return $stats;
    }

    /** @return list<array{type: string, value: int, is_percent: bool, locked: bool}> */
    private function fixedStats(ShareItem $runeInfo): array
    {
        return [[
            'type' => ShareItemStatType::BAG_SLOT->value,
            'value' => self::bagSlotBonus($runeInfo->rune_rarity),
            'is_percent' => false,
            'locked' => false,
        ]];
    }

    private function rollPassive(RuneRarity $rarity): ?array
    {
        if ($rarity->passiveChance() === 0) {
            return null;
        }

        if (random_int(1, 100) > $rarity->passiveChance()) {
            return null;
        }

        $passives = CombatPassiveType::cases();
        $passive = $passives[array_rand($passives)];
        [$min, $max] = $passive->valueRange();
        $value = random_int($min, $max);

        return [
            'type' => $passive->value,
            'value' => $value,
            'label' => $passive->label(),
            'description' => $passive->description($value),
        ];
    }

    private function consumeFromBackpack(Backpack $slot): void
    {
        if ($slot->count > 1) {
            $slot->count -= 1;
            $slot->save();
        } else {
            $slot->item->delete();
            $slot->delete();
        }
    }
}
