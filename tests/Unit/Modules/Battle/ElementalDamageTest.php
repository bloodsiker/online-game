<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Domain\Services\ElementalDamage;
use PHPUnit\Framework\TestCase;

final class ElementalDamageTest extends TestCase
{
    public function test_bonus_curve_points(): void
    {
        $this->assertSame(0.0, ElementalDamage::bonusPercent(0));
        $this->assertSame(0.0, ElementalDamage::bonusPercent(-40));
        $this->assertEqualsWithDelta(8.33, ElementalDamage::bonusPercent(50), 0.01);
        $this->assertEqualsWithDelta(16.67, ElementalDamage::bonusPercent(100), 0.01);
        $this->assertSame(25.0, ElementalDamage::bonusPercent(150));
        $this->assertEqualsWithDelta(31.67, ElementalDamage::bonusPercent(200), 0.01);
        $this->assertEqualsWithDelta(38.33, ElementalDamage::bonusPercent(250), 0.01);
        $this->assertSame(45.0, ElementalDamage::bonusPercent(300));
        $this->assertSame(45.0, ElementalDamage::bonusPercent(500));
    }

    public function test_bonus_uses_difference_of_power_and_resist(): void
    {
        $this->assertSame(25, ElementalDamage::bonus(damage: 100, attackPower: 150, targetResist: 0));
        $this->assertSame(0, ElementalDamage::bonus(damage: 100, attackPower: 60, targetResist: 60));
        $this->assertSame(0, ElementalDamage::bonus(damage: 100, attackPower: 30, targetResist: 90));
        $this->assertSame(17, ElementalDamage::bonus(damage: 100, attackPower: 150, targetResist: 50));
        $this->assertSame(0, ElementalDamage::bonus(damage: 0, attackPower: 150, targetResist: 0));
    }
}
