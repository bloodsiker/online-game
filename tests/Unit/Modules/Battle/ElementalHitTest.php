<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Share\Domain\Enums\Element;
use Mockery;
use PHPUnit\Framework\TestCase;
use Tests\Support\StubCombatant;

final class ElementalHitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_fire_attack_adds_bonus_on_top_of_armor_mitigated_damage(): void
    {
        $plain = $this->hit(new StubCombatant, new StubCombatant);
        $fire = $this->hit(new StubCombatant(element: Element::FIRE, elementPower: 150), new StubCombatant);

        $this->assertSame(0, $plain->getElementalDamage());
        $this->assertNull($plain->getElement());
        $this->assertSame((int) round($plain->getDamage() * 0.25), $fire->getElementalDamage());
        $this->assertSame($plain->getDamage() + $fire->getElementalDamage(), $fire->getDamage());
        $this->assertSame(Element::FIRE, $fire->getElement());
    }

    public function test_matching_resist_cancels_bonus_other_element_resist_does_not(): void
    {
        $attacker = new StubCombatant(element: Element::FIRE, elementPower: 60);

        $this->assertSame(0, $this->hit($attacker, new StubCombatant(elementResists: ['fire' => 60]))->getElementalDamage());
        $this->assertGreaterThan(0, $this->hit($attacker, new StubCombatant(elementResists: ['water' => 60]))->getElementalDamage());
    }

    public function test_dual_wield_hit_gets_element_only_from_its_own_hand(): void
    {
        $sheet = new StatSheet;
        $sheet->level = 12;
        $sheet->elementByHand = ['left' => ['element' => Element::FIRE, 'power' => 150]];
        $sheet->elementAttack = Element::FIRE;
        $sheet->elementPower = 150;

        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('between')->andReturn(100);
        $random->shouldReceive('chance')->andReturn(false);
        $calc = new HitCalculator($random);

        $left = $calc->hit($sheet, new StubCombatant, 100, 100, handSide: 'left');
        $right = $calc->hit($sheet, new StubCombatant, 100, 100, handSide: 'right');

        $this->assertGreaterThan(0, $left->getElementalDamage());
        $this->assertSame(0, $right->getElementalDamage());
        $this->assertNull($right->getElement());
    }

    public function test_crit_does_not_multiply_the_element_bonus(): void
    {
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('between')->andReturn(100);
        // Первый бросок — уворот (нет), второй — крит (да).
        $random->shouldReceive('chance')->andReturn(false, true);

        $crit = (new HitCalculator($random))->hit(new StubCombatant(critDamage: 300, element: Element::FIRE, elementPower: 150), new StubCombatant, 100, 100);

        $this->assertTrue($crit->isCritical());
        $this->assertSame(25, $crit->getElementalDamage());
        $this->assertGreaterThan(200, $crit->getDamage() - $crit->getElementalDamage());
    }

    private function hit(StubCombatant $attacker, StubCombatant $defender): FightHitDTO
    {
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('between')->andReturn(100);
        $random->shouldReceive('chance')->andReturn(false);

        return (new HitCalculator($random))->hit($attacker, $defender, 100, 100);
    }
}
