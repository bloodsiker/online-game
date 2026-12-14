<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Domain\Services\PlayerStatFormulas;
use Mockery;
use PHPUnit\Framework\TestCase;
use Tests\Support\StubCombatant;

final class AccuracyAndCritResistTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_crit_resist_cuts_only_the_bonus_above_a_normal_hit_and_is_capped(): void
    {
        $this->assertSame(160.0, PlayerStatFormulas::resistedCritDamage(175.0, 20));
        $this->assertSame(152.5, PlayerStatFormulas::resistedCritDamage(175.0, 90));
        $this->assertSame(175.0, PlayerStatFormulas::resistedCritDamage(175.0, 0));
        $this->assertSame(100.0, PlayerStatFormulas::resistedCritDamage(100.0, 30));
    }

    public function test_accuracy_lowers_the_targets_dodge_chance(): void
    {
        $defender = $this->sheet(dodge: 200);

        $withoutAccuracy = $this->dodgeChance($this->sheet(), $defender);
        $withAccuracy = $this->dodgeChance($this->sheet(accuracy: 120), $defender);
        $overkill = $this->dodgeChance($this->sheet(accuracy: 1000), $defender);

        $this->assertLessThan($withoutAccuracy, $withAccuracy);
        $this->assertSame($this->dodgeChance($this->sheet(), $this->sheet(dodge: 80)), $withAccuracy);
        $this->assertSame($this->dodgeChance($this->sheet(), $this->sheet()), $overkill);
    }

    public function test_crit_resist_of_a_player_reduces_incoming_physical_crit_damage(): void
    {
        $attacker = new StubCombatant(critDamage: 175);

        $plain = $this->critHit($attacker, $this->sheet());
        $resisted = $this->critHit($attacker, $this->sheet(critResist: 20));

        $multiplier = PlayerStatFormulas::effectiveCritDamage(175);
        $this->assertSame((int) round(100 * $multiplier / 100), $plain);
        $this->assertSame((int) round(100 * PlayerStatFormulas::resistedCritDamage($multiplier, 20) / 100), $resisted);
        $this->assertLessThan($plain, $resisted);
    }

    private function dodgeChance(StatSheet $attacker, StatSheet $defender): float
    {
        $chances = [];
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('chance')->andReturnUsing(function (float $percent) use (&$chances): bool {
            $chances[] = $percent;

            return true;
        });

        (new HitCalculator($random))->hit($attacker, $defender, 10, 10);

        return $chances[0];
    }

    private function critHit(StubCombatant $attacker, StatSheet $defender): int
    {
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('between')->andReturn(100);
        // Первый бросок — уворот (мимо), второй — крит (да).
        $random->shouldReceive('chance')->andReturn(false, true);

        return (new HitCalculator($random))->hit($attacker, $defender, 100, 100)->getDamage();
    }

    private function sheet(int $dodge = 0, int $accuracy = 0, int $critResist = 0): StatSheet
    {
        $sheet = new StatSheet;
        $sheet->level = 12;
        $sheet->dodge = $dodge;
        $sheet->accuracy = $accuracy;
        $sheet->critResist = $critResist;

        return $sheet;
    }
}
