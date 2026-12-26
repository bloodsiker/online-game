<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Battle;

use App\Modules\Battle\Application\Services\Combat\Boss\BossSummonBarrierService;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Player\Application\Services\PlayerRestrictionService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class AshLordMechanicsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        Schema::create('player_active_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('effect_id')->nullable();
            $table->unsignedBigInteger('battle_id')->nullable();
            $table->unsignedBigInteger('source_player_id')->nullable();
            $table->unsignedBigInteger('source_magic_skill_id')->nullable();
            $table->string('type')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('last_tick_at')->nullable();
            $table->timestamp('next_tick_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->integer('stacks')->default(0);
            $table->float('current_value')->nullable();
            $table->float('tick_remainder')->default(0);
            $table->timestamps();
        });
        Schema::create('battle_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('battle_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('location_monster_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    private function effect(int $playerId, ActiveEffectType $type, ?\DateTimeInterface $expires, float $value = 0): void
    {
        PlayerActiveEffect::query()->create([
            'player_id' => $playerId, 'type' => $type, 'applied_at' => now(), 'last_tick_at' => now(),
            'expires_at' => $expires, 'current_value' => $value,
        ]);
    }

    public function test_silence_is_active_until_expiry_and_reports_seconds_left(): void
    {
        $player = new Player;
        $player->id = 7;
        $service = new PlayerRestrictionService;

        $this->assertNull($service->silenceSecondsLeft($player));

        $this->effect(7, ActiveEffectType::SILENCE, now()->addSeconds(50));
        $left = $service->silenceSecondsLeft($player);
        $this->assertNotNull($left);
        $this->assertGreaterThanOrEqual(48, $left);

        PlayerActiveEffect::query()->update(['expires_at' => now()->subSecond()]);
        $this->assertNull($service->silenceSecondsLeft($player));
    }

    public function test_blind_chance_is_read_from_active_effect_and_clamped(): void
    {
        $player = new Player;
        $player->id = 8;
        $service = new PlayerRestrictionService;

        $this->assertSame(0.0, $service->blindMissChance($player));

        $this->effect(8, ActiveEffectType::BLIND, now()->addMinute(), 35);
        $this->assertSame(35.0, $service->blindMissChance($player));
    }

    public function test_restriction_types_are_timed_statuses_but_not_control(): void
    {
        foreach ([ActiveEffectType::SILENCE, ActiveEffectType::BLIND] as $type) {
            $this->assertTrue($type->isRestriction());
            $this->assertTrue($type->isTimedStatus());
            $this->assertFalse($type->isControl());
            $this->assertFalse($type->isDoT());
        }
        $this->assertTrue(ActiveEffectType::STUN->isTimedStatus());
    }

    public function test_barrier_holds_while_any_flagged_summon_is_alive(): void
    {
        $battle = new Battle;
        $battle->id = 1;
        $battle->boss_metadata = ['mechanic_data' => [
            'mechanic_5_barrier' => true,
            'mechanic_5_summoned_ids' => [101, 102],
            'mechanic_9_summoned_ids' => [201], // без флага барьера — не учитывается
        ]];
        DB::table('battle_details')->insert([
            ['battle_id' => 1, 'location_monster_id' => 101, 'status' => 1],
            ['battle_id' => 1, 'location_monster_id' => 102, 'status' => 0],
            ['battle_id' => 1, 'location_monster_id' => 201, 'status' => 1],
        ]);
        $service = new BossSummonBarrierService;

        $this->assertTrue($service->isActive($battle));

        DB::table('battle_details')->where('location_monster_id', 101)->update(['status' => 0]);
        $this->assertFalse($service->isActive($battle));
    }

    public function test_barrier_is_off_without_flagged_summons(): void
    {
        $battle = new Battle;
        $battle->id = 1;
        $battle->boss_metadata = null;

        $this->assertFalse((new BossSummonBarrierService)->isActive($battle));
    }

    public function test_new_mechanic_types_are_registered(): void
    {
        foreach ([BossMechanicType::MASS_DEBUFF, BossMechanicType::DISPEL_PLAYERS, BossMechanicType::REVIVE] as $type) {
            $this->assertTrue(class_exists($type->getClass()));
            $this->assertNotSame('', $type->getLabel());
        }
    }
}
