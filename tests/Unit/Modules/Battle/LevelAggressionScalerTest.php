<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Domain\Services\LevelAggressionScaler;
use Tests\TestCase;

class LevelAggressionScalerTest extends TestCase
{
    private function setConfig(array $override = []): void
    {
        config(['game.aggression_level_scaling' => array_merge([
            'enabled' => true, 'grace_levels' => 8, 'half_life_levels' => 20, 'floor' => 0.35, 'min_chance' => 10,
        ], $override)]);
    }

    public function test_no_reduction_within_grace(): void
    {
        $this->setConfig();
        $this->assertSame(70.0, (new LevelAggressionScaler)->scale(70, 10, 18));
    }

    public function test_reduces_with_level_gap_and_respects_floor(): void
    {
        $this->setConfig();
        $s = new LevelAggressionScaler;
        $this->assertEqualsWithDelta(49.5, $s->scale(70, 10, 28), 0.5);
        $this->assertEqualsWithDelta(24.5, $s->scale(70, 1, 100), 0.01);
    }

    public function test_min_chance_and_low_base(): void
    {
        $this->setConfig(['floor' => 0.0]);
        $s = new LevelAggressionScaler;
        $this->assertSame(10.0, $s->scale(70, 1, 200));
        $this->assertSame(5.0, $s->scale(5, 1, 200));
    }

    public function test_disabled_returns_base(): void
    {
        $this->setConfig(['enabled' => false]);
        $this->assertSame(70.0, (new LevelAggressionScaler)->scale(70, 1, 100));
    }
}
