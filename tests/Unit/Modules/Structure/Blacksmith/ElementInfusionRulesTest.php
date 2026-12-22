<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Structure\Blacksmith;

use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionRules;
use PHPUnit\Framework\TestCase;

final class ElementInfusionRulesTest extends TestCase
{
    public function test_weapon_chance_table(): void
    {
        $expected = [0 => 100, 70 => 100, 75 => 96, 80 => 92, 100 => 76, 110 => 68, 125 => 56, 140 => 44, 145 => 40, 150 => 0];
        foreach ($expected as $current => $chance) {
            $this->assertSame($chance, ElementInfusionRules::chance($current, ElementInfusionRules::WEAPON_CAP), "value {$current}");
        }
    }

    public function test_armor_chance_table(): void
    {
        $expected = [0 => 100, 25 => 100, 30 => 90, 35 => 80, 40 => 70, 45 => 60, 50 => 50, 55 => 40, 60 => 0];
        foreach ($expected as $current => $chance) {
            $this->assertSame($chance, ElementInfusionRules::chance($current, ElementInfusionRules::ARMOR_CAP), "value {$current}");
        }
    }

    public function test_caps_by_item_type(): void
    {
        $this->assertSame(150, ElementInfusionRules::capFor(ShareItemType::WEAPON));
        $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::HELMET));
        $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::CLOAK));
        $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::SHIELD));
        $this->assertSame(0, ElementInfusionRules::capFor(ShareItemType::GLOVES));
        $this->assertSame(0, ElementInfusionRules::capFor(ShareItemType::RING));
    }

    public function test_costs_grow_with_value(): void
    {
        $this->assertSame(30000, ElementInfusionRules::infuseCost(0));
        $this->assertSame(247500, ElementInfusionRules::infuseCost(145));
        $this->assertSame(500000, ElementInfusionRules::resetCost(100));
    }
}
