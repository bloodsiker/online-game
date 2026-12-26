<?php

declare(strict_types=1);

namespace App\Modules\Backpack\Presentation\ViewData;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Presentation\Services\ItemUpgradeFrame;
use App\Modules\Player\Application\ItemTooltip\PlayerInjuryTooltipStrategy;
use App\Modules\Player\Application\Services\PlayerInjuryService;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final class EquipmentPageData
{
    public function __construct(
        private readonly PlayerInjuryService $injuries,
        private readonly ItemTooltipCollector $tooltips,
    ) {}

    public function make(User $user): array
    {
        $player = $user->player;
        $equip = $player->playerEquip;
        $injuries = $this->injuries->activeByEquipmentColumn($player);
        $artifacts = $player->artifactsByRarity()->pluck('item')->filter(fn (?Item $item) => $item?->itemInfo !== null);
        $souvenirs = $player->souvenirs->pluck('item')->filter(fn (?Item $item) => $item?->itemInfo !== null);
        $slots = [];
        $items = collect($artifacts)->merge($souvenirs);
        foreach ($this->slots() as $slot => [$relation, $placeholder]) {
            $item = $equip?->{$relation};
            $mirror = match ($slot) {
                'hand_left' => $equip?->hand_left_mirror,
                'hand_right' => $equip?->hand_right_mirror,
                default => null,
            };
            $injury = $injuries->get($slot);
            if ($item?->itemInfo) {
                $items->push($item);
            }
            $slots[$slot] = [
                'item' => $this->item($item ?? $mirror, $mirror !== null),
                'placeholder' => asset("img/bg/slots/empty_slot_{$placeholder}.webp"),
                'injury' => $injury ? [
                    'id' => $injury->tooltipId(),
                    'image' => $injury->imageUrl(),
                    'name' => $injury->displayName(),
                    'severity' => $injury->severity->value,
                    'expires' => $injury->expires_at->timestamp,
                    'label' => $injury->tooltip(),
                ] : null,
            ];
        }

        $this->tooltips->collectFrom(new ItemModelTooltipStrategy($items))
            ->collectFrom(new PlayerInjuryTooltipStrategy($injuries));

        return [
            'slots' => $slots,
            'artifacts' => $artifacts->map(fn (Item $item) => $this->item($item))->filter()->values()->all(),
            'souvenirs' => $souvenirs->map(fn (Item $item) => $this->item($item))->filter()->values()->all(),
            'avatar' => public_media_url($user->profile?->avatar, fallback: 'img/avatar/dark_elf.jpg'),
            'name' => $user->name,
            'tooltips' => $this->tooltips->all(),
        ];
    }

    private function item(?Item $item, bool $mirror = false): ?array
    {
        if (! $item?->itemInfo) {
            return null;
        }

        return [
            'id' => $item->id,
            'name' => $item->itemInfo->name,
            'image' => $item->itemInfo->image,
            'upgradeFrame' => ItemUpgradeFrame::forLevel((int) $item->upgrade_lvl),
            'removeUrl' => $mirror ? null : route('items.put_off', $item->id),
        ];
    }

    private function slots(): array
    {
        return [
            'earring1' => ['earring1Slot', 'earring'], 'earring2' => ['earring2Slot', 'earring'],
            'necklace1' => ['necklace1Slot', 'necklace'], 'necklace2' => ['necklace2Slot', 'necklace'],
            'helmet' => ['helmetSlot', 'helm'], 'shoulder' => ['shoulderSlot', 'shoulder'],
            'forearm' => ['forearmSlot', 'forearm'], 'hand_left' => ['handLeft', 'hand_left'],
            'hand_right' => ['handRight', 'hand_right'], 'armor' => ['armorSlot', 'armor'],
            'legging' => ['leggingSlot', 'legging'], 'chain_armor' => ['chainArmorSlot', 'chain_armor'],
            'shoes' => ['shoesSlot', 'shoes'],
            'ring1' => ['ring1Slot', 'ring'], 'ring2' => ['ring2Slot', 'ring'], 'ring3' => ['ring3Slot', 'ring'],
            'ring4' => ['ring4Slot', 'ring'], 'ring5' => ['ring5Slot', 'ring'],
            'belt_first' => ['beltFirstSlot', 'belt'], 'belt_second' => ['beltSecondSlot', 'belt'],
            'bag_first' => ['bagFirstSlot', 'bag'], 'bag_second' => ['bagSecondSlot', 'bag'],
            'cloak' => ['cloakSlot', 'cloak'], 'quiver' => ['quiverSlot', 'quiver'],
        ];
    }
}
