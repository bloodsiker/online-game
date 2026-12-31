<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Player;

use App\Modules\Player\Domain\Services\PlayerStatFormulas;
use PHPUnit\Framework\TestCase;

class PlayerStatFormulasTest extends TestCase
{
    public function test_intelligence_damage_percent_method_no_longer_exists(): void
    {
        $this->assertFalse(
            method_exists(PlayerStatFormulas::class, 'intelligenceDamagePercent'),
            'intelligenceDamagePercent() was superseded by MagicHitCalculator::power_coefficient and must be removed, not left dead.'
        );
    }

    public function test_strength_damage_percent_still_works(): void
    {
        // Regression guard: Step 1 must not touch strengthDamagePercent().
        $this->assertGreaterThan(0.0, PlayerStatFormulas::strengthDamagePercent(50.0, 12));
    }

    public function test_magic_crit_chance_above_base_grows_slower_at_higher_levels(): void
    {
        // До базы 30% — 1:1 на любом уровне.
        $this->assertSame(30.0, PlayerStatFormulas::effectiveMagicCriticalChance(rawChance: 30, levelScale: 6.0));
        // Уровень 12 и ниже (масштаб 1) — прежняя кривая.
        $this->assertEqualsWithDelta(56.25, PlayerStatFormulas::effectiveMagicCriticalChance(rawChance: 93), 0.01);
        // ~67 уровень боя: те же 93 маг-крита дают ~39%, а не 56%.
        $this->assertEqualsWithDelta(39.0, PlayerStatFormulas::effectiveMagicCriticalChance(rawChance: 93, levelScale: 67.5 / 12), 0.1);
        // Потолок 75% не превышается даже при огромной стате.
        $this->assertLessThan(75.0, PlayerStatFormulas::effectiveMagicCriticalChance(rawChance: 100000, levelScale: 6.0));
    }
}
