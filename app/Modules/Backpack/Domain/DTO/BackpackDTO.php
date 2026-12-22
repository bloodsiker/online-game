<?php

declare(strict_types=1);

namespace App\Modules\Backpack\Domain\DTO;

use Illuminate\Database\Eloquent\Collection;

final class BackpackDTO
{
    public function __construct(
        protected readonly Collection $backpack,
        protected readonly Collection $items,
        protected readonly int $countItems,
        protected readonly string $group,
    ) {}

    public function getBackpack(): Collection
    {
        return $this->backpack;
    }

    public function getItems(): Collection
    {
        return $this->items;
    }

    public function getTradeGoods(): Collection
    {
        return $this->items->get('trade_goods', new Collection);
    }

    public function getCountItems(): int
    {
        return $this->countItems;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function hasWeapon(): bool
    {
        return $this->items->has('weapon');
    }

    public function getWeapon(): Collection
    {
        return $this->items->get('weapon');
    }

    public function hasTool(): bool
    {
        return $this->items->has('tool');
    }

    public function getTool(): Collection
    {
        return $this->items->get('tool');
    }

    public function hasBag(): bool
    {
        return $this->items->has('bag');
    }

    public function getBag(): Collection
    {
        return $this->items->get('bag');
    }

    public function hasBelt(): bool
    {
        return $this->items->has('belt');
    }

    public function getBelt(): Collection
    {
        return $this->items->get('belt');
    }

    public function hasShield(): bool
    {
        return $this->items->has('shield');
    }

    public function getShield(): Collection
    {
        return $this->items->get('shield');
    }

    public function hasArmor(): bool
    {
        return $this->items->has('armor');
    }

    public function getArmor(): Collection
    {
        return $this->items->get('armor');
    }

    public function hasPotion(): bool
    {
        return $this->items->has('potion');
    }

    public function getPotion(): Collection
    {
        return $this->items->get('potion');
    }

    public function hasFood(): bool
    {
        return $this->items->has('eat');
    }

    public function getFood(): Collection
    {
        return $this->items->get('eat');
    }

    public function hasResource(): bool
    {
        return $this->items->has('resource');
    }

    public function getResource(): Collection
    {
        return $this->items->get('resource');
    }

    public function hasScroll(): bool
    {
        return $this->items->has('scroll');
    }

    public function getScroll(): Collection
    {
        return $this->items->get('scroll');
    }

    public function hasRecipe(): bool
    {
        return $this->items->has('recipe');
    }

    public function getRecipe(): Collection
    {
        return $this->items->get('recipe');
    }

    public function hasChest(): bool
    {
        return $this->items->has('chest');
    }

    public function getChest(): Collection
    {
        return $this->items->get('chest');
    }

    /** Камни (самоцветы), камни стихий и оправы показываются одним разделом «Камни» */
    public function hasGems(): bool
    {
        return $this->items->has('gem') || $this->items->has('element_stone') || $this->items->has('mount');
    }

    public function getGems(): Collection
    {
        return $this->items->get('gem', new Collection)
            ->merge($this->items->get('element_stone', new Collection))
            ->merge($this->items->get('mount', new Collection));
    }

    /** Руны и рунные ключи показываются одним разделом «Руны» */
    public function hasRunes(): bool
    {
        return $this->items->has('rune') || $this->items->has('rune_key');
    }

    public function getRunes(): Collection
    {
        return $this->items->get('rune', new Collection)->merge($this->items->get('rune_key', new Collection));
    }
}
