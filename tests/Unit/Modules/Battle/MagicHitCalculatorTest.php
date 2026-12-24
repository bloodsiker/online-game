<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\Combat\MagicHitCalculator;
use App\Modules\Share\Domain\Enums\Element;
use PHPUnit\Framework\TestCase;
use Tests\Support\StubCombatant;

class MagicHitCalculatorTest extends TestCase
{
    public function test_damage_with_no_intelligence_or_resistance_equals_base_roll(): void
    {
        $calc = new MagicHitCalculator;
        $attacker = new StubCombatant(level: 12);
        $defender = new StubCombatant(level: 12);

        $hit = $calc->hit($attacker, $defender, minDamage: 10, maxDamage: 10, powerCoefficient: 0.3);

        $this->assertSame(10, $hit->getDamage());
        $this->assertFalse($hit->isDodge());
        $this->assertFalse($hit->isCritical());
    }

    public function test_intelligence_and_magic_attack_both_add_to_raw_damage(): void
    {
        $calc = new MagicHitCalculator;
        // Интеллект идёт через мягкий потолок (PlayerStatFormulas::cappedIntelligence):
        // 200 * 20 / (20 + 200) = 18.18; + 9 (снаряжение) = 27.18; * 0.3 = 8.15 → 8; 10 + 8 = 18
        $attacker = new StubCombatant(level: 12, intelligence: 21, magicAttack: 9);
        $defender = new StubCombatant(level: 12);

        $hit = $calc->hit($attacker, $defender, minDamage: 10, maxDamage: 10, powerCoefficient: 0.3);

        $this->assertSame(18, $hit->getDamage());
    }

    public function test_magic_resistance_mitigates_like_armor_softcap(): void
    {
        $calc = new MagicHitCalculator;
        $attacker = new StubCombatant(level: 12);
        // damageMultiplier = 220 / (220 + 220) = 0.5 at reference level 12
        $defender = new StubCombatant(level: 12, magicResistance: 220);

        $hit = $calc->hit($attacker, $defender, minDamage: 100, maxDamage: 100, powerCoefficient: 0.3);

        $this->assertSame(50, $hit->getDamage());
    }

    public function test_damage_never_drops_below_one(): void
    {
        $calc = new MagicHitCalculator;
        $attacker = new StubCombatant(level: 12);
        $defender = new StubCombatant(level: 12, magicResistance: 100000);

        $hit = $calc->hit($attacker, $defender, minDamage: 1, maxDamage: 1, powerCoefficient: 0.0);

        $this->assertSame(1, $hit->getDamage());
    }

    public function test_heal_ignores_target_resistance_entirely(): void
    {
        $calc = new MagicHitCalculator;
        $caster = new StubCombatant(level: 12, intelligence: 21);

        // magic_power = cappedIntelligence(21) = 18.18; * 0.4 = 7.27 → 7; база 50 → 57
        $healed = $calc->heal($caster, minHeal: 50, maxHeal: 50, powerCoefficient: 0.4);

        $this->assertSame(57, $healed);
    }

    public function test_zero_magic_critical_chance_never_crits(): void
    {
        $calc = new MagicHitCalculator;
        $attacker = new StubCombatant(level: 12, magicCriticalChance: 0);
        $defender = new StubCombatant(level: 12);

        $hit = $calc->hit($attacker, $defender, minDamage: 10, maxDamage: 10, powerCoefficient: 0.3);

        $this->assertFalse($hit->isCritical());
        $this->assertSame(10, $hit->getDamage());
    }

    public function test_magic_critical_ignores_physical_crit_damage(): void
    {
        $calc = new MagicHitCalculator;
        // critDamage (физический) = 300, но магический крит берёт свою отдельную
        // стату magicCritDamage (база 175 по умолчанию) — физический тут роли не играет.
        $attacker = new StubCombatant(level: 12, magicCriticalChance: 100, critDamage: 300);
        $defender = new StubCombatant(level: 12);

        $hit = $this->criticalHit($calc, $attacker, $defender);

        $this->assertTrue($hit->isCritical());
        $this->assertSame(18, $hit->getDamage());
    }

    public function test_magic_critical_scales_with_own_gear_driven_stat_and_softcaps(): void
    {
        $calc = new MagicHitCalculator;
        // magicCritDamage = 300 (выше CRIT_DAMAGE_BASE=175) -> софткап к 237.5%
        // (см. PlayerStatFormulas::effectiveCritDamage): 10 * 2.375 = 23.75 -> round 24.
        $attacker = new StubCombatant(level: 12, magicCriticalChance: 100, magicCritDamage: 300);
        $defender = new StubCombatant(level: 12);

        $hit = $this->criticalHit($calc, $attacker, $defender);

        $this->assertTrue($hit->isCritical());
        $this->assertSame(24, $hit->getDamage());
    }

    public function test_target_magic_resistance_lowers_magic_crit_rate(): void
    {
        $calc = new MagicHitCalculator;
        $attacker = new StubCombatant(level: 65, magicCriticalChance: 30);
        $plain = new StubCombatant(level: 65, magicResistance: 0);
        $resistant = new StubCombatant(level: 65, magicResistance: 650);

        $crits = static function (StubCombatant $defender) use ($calc, $attacker): int {
            $count = 0;
            for ($i = 0; $i < 4000; $i++) {
                $count += $calc->hit($attacker, $defender, minDamage: 10, maxDamage: 10, powerCoefficient: 0.0)->isCritical() ? 1 : 0;
            }

            return $count;
        };

        $this->assertEqualsWithDelta(0.30, $crits($plain) / 4000, 0.04);
        // 650 сопротивления на 65 ур. режут шанс примерно на 40%: 30% -> ~18%.
        $this->assertEqualsWithDelta(0.18, $crits($resistant) / 4000, 0.04);
    }

    public function test_element_of_attacker_adds_bonus_to_spell_damage(): void
    {
        $calc = new MagicHitCalculator;
        $defender = new StubCombatant(level: 12);

        $plain = $calc->hit(new StubCombatant(level: 12), $defender, minDamage: 100, maxDamage: 100, powerCoefficient: 0.3);
        $fire = $calc->hit(new StubCombatant(level: 12, element: Element::FIRE, elementPower: 150), $defender, minDamage: 100, maxDamage: 100, powerCoefficient: 0.3);

        $this->assertSame(100, $plain->getDamage());
        $this->assertSame(125, $fire->getDamage());
        $this->assertSame(25, $fire->getElementalDamage());
    }

    /**
     * Шанс маг-крита проходит через мягкий потолок (PlayerStatFormulas::effectiveMagicCriticalChance),
     * поэтому даже «100» — не гарантия: бьём, пока не выпадет крит.
     */
    private function criticalHit(MagicHitCalculator $calc, StubCombatant $attacker, StubCombatant $defender): FightHitDTO
    {
        for ($i = 0; $i < 500; $i++) {
            $hit = $calc->hit($attacker, $defender, minDamage: 10, maxDamage: 10, powerCoefficient: 0.3);
            if ($hit->isCritical()) {
                return $hit;
            }
        }

        $this->fail('за 500 ударов не выпало ни одного крита');
    }
}
