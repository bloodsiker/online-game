<?php

declare(strict_types=1);

namespace App\Modules\Backpack\Presentation\ViewData;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Presentation\Services\ItemUpgradeFrame;
use App\Modules\Share\Domain\Enums\ShareItemType as Type;

final class BackpackPageData
{
    public function make(array $view): array
    {
        $data = $view['data'];
        $user = $view['user'];
        $present = fn (Backpack $entry) => $this->item($entry, $view);

        $sections = [];
        if ($data->getGroup() === 'main') {
            foreach ($this->categories() as $id => [$title, $types]) {
                $items = collect($types)->flatMap(fn (string $type) => $data->getItems()->get($type, collect())->all());
                if ($items->isNotEmpty()) {
                    $sections[] = ['id' => $id, 'title' => __($title), 'items' => $items->sortBy(fn (Backpack $entry) => [$entry->sort_order, $entry->id])->map($present)->values()->all()];
                }
            }
        } elseif (in_array($data->getGroup(), ['key', 'quest', 'artifact', 'gift', 'misc'], true)) {
            $sections[] = ['id' => $data->getGroup(), 'title' => null, 'items' => $data->getBackpack()->map($present)->values()->all()];
        }

        return [
            'group' => $data->getGroup(),
            'sections' => $sections,
            'used' => $data->getCountItems(),
            'capacity' => $user->getBagCount(),
            'money' => format_money($user->money),
            'diamond' => format_money($user->diamond),
            'tooltips' => $view['tooltips'],
            'targets' => $view['debuffTargets'],
            'urls' => [
                'order' => route('backpack.order'),
                'gift' => route('gifts.send'),
            ],
            'labels' => [
                'container' => __('item-container.open'),
                'cube' => __('combo-cube.open'),
                'treasure' => __('treasure.check'),
                'assemble' => __('treasure.assemble'),
                'gift' => __('gift.give'),
                'recipient' => __('gift.recipient'),
                'giftMessage' => __('gift.message'),
                'giftPlaceholder' => __('gift.message_placeholder'),
                'anonymous' => __('gift.anonymous'),
                'anonymousHint' => __('gift.anonymous_hint'),
                'send' => __('gift.send'),
                'giftError' => __('gift.error'),
            ],
        ];
    }

    private function item(Backpack $entry, array $view): array
    {
        $item = $entry->item;
        $share = $item->itemInfo;
        $type = $share->type;
        $id = (int) $item->id;
        $has = fn (string $flag) => in_array($id, $view[$flag], true);
        $wearable = in_array($type, [Type::ARTIFACT, Type::SOUVENIR], true) && (int) $share->count_use === 0;
        $usable = $type === Type::KEY
            ? $has('teleportUseKeyItemIds')
            : ! $wearable && ($share->is_use || in_array($type, [Type::POTION, Type::EAT, Type::SCROLL, Type::ARTIFACT, Type::CHEST], true));

        $actions = ['info' => route('items.info', $id)];
        if ($entry->isEquipped()) {
            $actions['unequip'] = route('items.put_off', $id);
        } elseif ($wearable || (! in_array($type, [Type::ARTIFACT, Type::SOUVENIR], true) && $type->isEquipment())) {
            $actions['equip'] = route('items.put_on', $id);
        }
        if ($usable) {
            $actions['use'] = route('items.use', $id);
        }

        match ($type) {
            Type::HOLIDAY_GIFT => $actions['use'] = route('holiday_gifts.open', $id),
            Type::CHEST => $actions['use'] = $has('lockedChestItemIds') ? route('items.lockpick.show', $id) : route('items.open_chest', $id),
            Type::ARROW => $actions['quiver'] = route('items.fill_quiver', $id),
            Type::CONTAINER => $actions['container'] = route('items.container.show', $id),
            Type::COMBO_CUBE => $actions['cube'] = route('items.combo-cube.show', $id),
            Type::TREASURE_MAP => $actions['treasure'] = route('treasure.check', $id),
            Type::TREASURE_MAP_FRAGMENT => $actions['assemble'] = route('treasure.assemble', $id),
            Type::BOOK => $actions['learn'] = route('magic_skill.learn', $item->share_item_id),
            Type::RECIPE => $has('learnableRecipeItemIds') ? $actions['learn'] = route('profession.recipe.learn', $item->share_item_id) : null,
            Type::GIFT => $actions['gift'] = true,
            default => null,
        };
        $actions['chat'] = true;
        if ($has('droppableItemIds')) {
            $actions['drop'] = route('items.drop', $id);
        }

        return [
            'id' => $id,
            'backpackId' => (int) $entry->id,
            'name' => $type === Type::TREASURE_MAP ? $item->getName() : $share->name,
            'image' => asset($share->image),
            'count' => (int) $entry->count,
            'upgradeFrame' => ItemUpgradeFrame::forLevel((int) $item->upgrade_lvl),
            'socketIndicators' => $view['tooltips'][$id]['socketIndicators'] ?? [],
            'runeIndicators' => $view['tooltips'][$id]['runeIndicators'] ?? [],
            'actions' => $actions,
            'useMode' => match (true) {
                $type === Type::HOLIDAY_GIFT => 'holidayGift',
                $type === Type::CHEST => $has('lockedChestItemIds') ? 'lockpick' : 'chest',
                $has('debuffTargetItemIds') => 'target',
                $has('renameItemIds') => 'rename',
                $has('changeRaceItemIds') => 'race',
                $has('changeAvatarItemIds') => 'avatar',
                $entry->count > 1 && $has('bulkUseItemIds') => 'bulk',
                default => 'simple',
            },
        ];
    }

    private function categories(): array
    {
        return [
            'equipment' => ['Оружие, щиты и инструменты', ['weapon', 'shield', 'tool']],
            'armor' => ['Доспехи', Type::values(Type::armorTypes())],
            'accessories' => ['Аксессуары', ['bag', 'belt', 'necklace', 'earring', 'ring', 'quiver', 'arrow']],
            'potions' => ['Боевые эффекты', ['potion']],
            'food' => ['Еда', ['eat']],
            'resources' => ['Ресурсы', ['resource']],
            'scrolls' => ['Свитки', ['scroll']],
            'containers' => ['item-container.section', ['container', 'combo_cube']],
            'treasure_maps' => ['treasure.maps', ['treasure_map', 'treasure_map_fragment']],
            'recipes' => ['Рецепты', ['recipe']],
            'books' => ['Книги заклинаний', ['book', 'boss_manual']],
            'chests' => ['Шкатулки', ['chest', 'holiday_gift', 'lockpick']],
            'gems' => ['Камни', ['gem', 'mount']],
            'runes' => ['Руны', ['rune', 'rune_key']],
            'trade_goods' => ['Торговые товары', ['trade_goods']],
        ];
    }
}
