<?php

declare(strict_types=1);

namespace App\Modules\Backpack\Presentation\ViewData;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Application\Services\GodRuneChargeQuote;
use App\Modules\Item\Presentation\Services\ItemUpgradeFrame;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ShareItemType as Type;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;

final class BackpackPageData
{
    public function __construct(private readonly ?GodRuneChargeQuote $chargeQuote = null) {}

    public function make(array $view): array
    {
        $data = $view['data'];
        $user = $view['user'];
        $runeIds = $data->getBackpack()
            ->filter(fn (Backpack $entry): bool => $this->hasEffect($entry->item->itemInfo, ItemEffectType::CHARGE_GOD_RUNE))
            ->map(fn (Backpack $entry): int => (int) $entry->item->share_item_id)
            ->unique()->values()->all();
        $view['chargeQuotes'] = $runeIds === []
            ? []
            : ($this->chargeQuote ?? app(GodRuneChargeQuote::class))->forRunes($user, $runeIds);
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
            'useLabel' => $this->useLabel($share),
            'charge' => $view['chargeQuotes'][(int) $item->share_item_id] ?? null,
            'useMode' => match (true) {
                isset($view['chargeQuotes'][(int) $item->share_item_id]) => 'charge',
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

    /** Своя подпись пункта «Использовать» для предметов с особым действием (руны богов). */
    private function useLabel(ShareItem $share): ?string
    {
        return match (true) {
            $this->hasEffect($share, ItemEffectType::CHARGE_GOD_RUNE) => __('Зарядить руну'),
            $this->hasEffect($share, ItemEffectType::OPEN_GOD_TREASURY) => __('Открыть руну'),
            default => null,
        };
    }

    private function hasEffect(?ShareItem $share, ItemEffectType $type): bool
    {
        return $share !== null && $share->relationLoaded('effects')
            && $share->effects->contains(fn ($effect): bool => $effect->effect_type === $type);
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
            'gems' => ['Камни', ['gem', 'element_stone', 'mount']],
            'runes' => ['Руны', ['rune', 'rune_key']],
            'trade_goods' => ['Торговые товары', ['trade_goods']],
        ];
    }
}
