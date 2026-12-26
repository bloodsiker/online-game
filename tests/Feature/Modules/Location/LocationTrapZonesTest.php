<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Location;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Interface\Application\Services\PlayerEffectStateBroadcaster;
use App\Modules\Location\Application\Services\TrapHotspotRotator;
use App\Modules\Location\Application\Services\TrapService;
use App\Modules\Location\Application\Services\TrapStuckService;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

final class LocationTrapZonesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('cache.default', 'array');
        DB::purge('sqlite');

        Schema::create('players', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('hp_now');
            $table->integer('hp_max');
            $table->integer('mp_now')->default(0);
            $table->integer('mp_max')->default(0);
            $table->timestamps();
        });
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
        });
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id')->nullable();
            $table->unsignedBigInteger('dungeon_id')->nullable();
            $table->boolean('is_locked')->default(false);
        });
        Schema::create('location_traps', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32);
            $table->string('mode', 16)->default('points');
            $table->unsignedBigInteger('map_id')->nullable();
            $table->unsignedTinyInteger('trigger_chance')->default(100);
            $table->unsignedSmallInteger('active_count')->default(0);
            $table->unsignedInteger('rotate_minutes')->default(0);
            $table->timestamp('next_rotate_at')->nullable();
            $table->json('excluded_location_ids')->nullable();
            $table->json('name');
            $table->json('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('location_trap_points', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_trap_id');
            $table->unsignedBigInteger('location_id');
            $table->string('direction', 8)->nullable();
            $table->unsignedBigInteger('to_location_id')->nullable();
            $table->timestamps();
        });
        Schema::create('location_trap_hotspots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_trap_id');
            $table->unsignedBigInteger('location_id');
            $table->timestamp('expires_at');
        });

        Schema::create('effects', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->string('type')->nullable();
            $table->string('active_type')->nullable();
        });
        Schema::create('player_active_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('effect_id');
            $table->unsignedBigInteger('battle_id')->nullable();
            $table->string('type')->nullable();
            $table->unsignedBigInteger('source_player_id')->nullable();
            $table->unsignedBigInteger('source_magic_skill_id')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('last_tick_at')->nullable();
            $table->timestamp('next_tick_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->integer('stacks')->default(0);
            $table->float('current_value')->default(0);
            $table->float('tick_remainder')->default(0);
            $table->timestamps();
        });
        DB::table('effects')->insert(['id' => 1, 'slug' => 'trap_poison', 'type' => 'debuff', 'active_type' => 'poison']);

        DB::table('maps')->insert([['id' => 24], ['id' => 25]]);
        // Карта 24: 10–15 обычные, 16 — данж, 17 — закрыта квестом. Карта 25: 20.
        DB::table('locations')->insert([
            ['id' => 10, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 11, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 12, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 13, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 14, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 15, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 16, 'map_id' => 24, 'dungeon_id' => 1, 'is_locked' => false],
            ['id' => 17, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => true],
            ['id' => 20, 'map_id' => 25, 'dungeon_id' => null, 'is_locked' => false],
        ]);

        $sheet = new StatSheet;
        $sheet->hpMax = 1000;
        $stats = Mockery::mock(PlayerStatService::class);
        $stats->shouldReceive('resolve')->andReturn($sheet);
        $stats->shouldReceive('cachedSheet')->andReturn(null);
        $stats->shouldReceive('invalidate');
        $this->app->instance(PlayerStatService::class, $stats);

        $broadcaster = Mockery::mock(PlayerEffectStateBroadcaster::class);
        $broadcaster->shouldReceive('broadcast');
        $this->app->instance(PlayerEffectStateBroadcaster::class, $broadcaster);

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('countByShareItemIds')->andReturnUsing(fn (User $user, array $ids): array => array_fill_keys($ids, 0));
        $this->app->instance(BackpackService::class, $backpack);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_point_trap_fires_only_on_its_crossing(): void
    {
        $trap = $this->trap('poison_water', 'points', config: ['damage_percent' => 10, 'effect_slug' => '']);
        $trap->points()->create(['location_id' => 10, 'direction' => 'east', 'to_location_id' => 11]);
        $user = $this->user(hp: 800);

        $this->assertSame([], app(TrapService::class)->onLeave($user, 10, 'west', 12)->messages);
        $this->assertSame([], app(TrapService::class)->onLeave($user, 10, 'east', 12)->messages);
        $this->assertNotSame([], app(TrapService::class)->onLeave($user, 10, 'east', 11)->messages);
        $this->assertSame(700, $this->hp());
        // Ловушка на переходах не срабатывает при входе.
        $this->assertSame([], app(TrapService::class)->onEnter($user, Location::query()->findOrFail(10))->messages);
    }

    public function test_whole_map_chance_trap_skips_other_maps_dungeons_and_excluded_locations(): void
    {
        $this->trap('poison_water', 'chance', mapId: 24, excluded: [12], config: ['damage_percent' => 10]);
        $user = $this->user(hp: 800);
        $service = app(TrapService::class);

        foreach ([20, 16, 12] as $locationId) {
            $this->assertSame([], $service->onEnter($user, Location::query()->findOrFail($locationId))->messages, 'location '.$locationId);
        }
        $this->assertSame(800, $this->hp());

        $outcome = $service->onEnter($user, Location::query()->findOrFail(11));
        $this->assertCount(2, $outcome->messages);
        $this->assertSame(700, $this->hp());
        $this->assertSame(1, DB::table('player_active_effects')->where('effect_id', 1)->count());
        $this->assertEquals(10, DB::table('player_active_effects')->value('current_value'));
    }

    public function test_listed_zone_and_trigger_chance(): void
    {
        $trap = $this->trap('poison_water', 'chance', chance: 1, config: ['damage_percent' => 10, 'effect_slug' => '']);
        $trap->points()->create(['location_id' => 13]);
        $user = $this->user(hp: 100000);
        $service = app(TrapService::class);

        $this->assertSame([], $service->onEnter($user, Location::query()->findOrFail(14))->messages);

        $fired = 0;
        for ($i = 0; $i < 300; $i++) {
            $fired += $service->onEnter($user, Location::query()->findOrFail(13))->messages === [] ? 0 : 1;
        }
        $this->assertLessThan(30, $fired, 'шанс 1% не должен срабатывать постоянно');
    }

    public function test_damage_is_rolled_inside_the_configured_range(): void
    {
        $this->trap('poison_water', 'chance', mapId: 24, config: ['damage_percent' => 10, 'damage_percent_max' => 20, 'effect_slug' => '']);
        $user = $this->user(hp: 900);
        $seen = [];

        for ($i = 0; $i < 40; $i++) {
            DB::table('players')->update(['hp_now' => 900]);
            app(TrapService::class)->onEnter($user, Location::query()->findOrFail(10));
            $lost = 900 - $this->hp();
            $this->assertGreaterThanOrEqual(100, $lost);
            $this->assertLessThanOrEqual(200, $lost);
            $seen[$lost] = true;
        }
        $this->assertGreaterThan(1, count($seen));
    }

    public function test_rotating_trap_fires_only_on_current_hotspots_and_moves_them_on_schedule(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        $trap = $this->trap('quagmire', 'rotating', mapId: 24, excluded: [10], activeCount: 2, rotateMinutes: 30, config: ['damage_percent' => 5, 'stuck_seconds' => 0]);
        $rotator = app(TrapHotspotRotator::class);

        $this->assertSame([11, 12, 13, 14, 15], $rotator->pool($trap));
        $this->assertSame(1, $rotator->tick(now()));
        $hot = DB::table('location_trap_hotspots')->pluck('location_id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $this->assertCount(2, $hot);
        $this->assertSame([], array_diff($hot, [11, 12, 13, 14, 15]));

        $user = $this->user(hp: 900);
        $cold = array_values(array_diff([11, 12, 13, 14, 15], $hot))[0];
        $this->assertSame([], app(TrapService::class)->onEnter($user, Location::query()->findOrFail($cold))->messages);
        $this->assertNotSame([], app(TrapService::class)->onEnter($user, Location::query()->findOrFail($hot[0]))->messages);

        // До срока смены — ничего, после — новые очаги.
        Carbon::setTestNow('2026-12-15 12:20:00');
        $this->assertSame(0, $rotator->tick(now()));
        Carbon::setTestNow('2026-12-15 12:30:00');
        $this->assertSame(1, $rotator->tick(now()));
        $this->assertSame(2, DB::table('location_trap_hotspots')->count());
        $this->assertSame('2026-12-15 13:00:00', $trap->fresh()->next_rotate_at->format('Y-m-d H:i:s'));
    }

    public function test_quagmire_holds_the_hero_until_the_time_runs_out(): void
    {
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->trap('quagmire', 'chance', mapId: 24, config: ['damage_percent' => 5, 'stuck_seconds' => 20, 'stuck_message' => 'Увязли ещё на :seconds сек.']);
        $user = $this->user(hp: 900);
        $stuck = app(TrapStuckService::class);

        $outcome = app(TrapService::class)->onEnter($user, Location::query()->findOrFail(10));

        $this->assertSame(850, $this->hp());
        $this->assertStringContainsString('20', (string) $outcome->message());
        $this->assertSame('Увязли ещё на 20 сек.', $stuck->blockMessage($user));
        $this->assertSame(Carbon::parse('2026-12-15 12:00:20')->getTimestamp() * 1000, $stuck->stuckUntilMs($user));
        Carbon::setTestNow('2026-12-15 12:00:15');
        $this->assertSame('Увязли ещё на 5 сек.', $stuck->blockMessage($user));
        Carbon::setTestNow('2026-12-15 12:00:21');
        $this->assertNull($stuck->blockMessage($user));
        $this->assertNull($stuck->stuckUntilMs($user));
    }

    public function test_veil_is_ignored_as_a_zone_trap(): void
    {
        $this->trap('veil', 'chance', mapId: 24, config: ['damage_percent' => 25]);
        $user = $this->user(hp: 800);

        $this->assertSame([], app(TrapService::class)->onEnter($user, Location::query()->findOrFail(10))->messages);
        $this->assertSame(800, $this->hp());
    }

    public function test_warnings_show_point_traps_and_only_current_hotspots(): void
    {
        $bridge = $this->trap('crossing', 'points', config: ['warning' => 'Мост гнилой.']);
        $bridge->points()->create(['location_id' => 10, 'direction' => 'east']);
        $swamp = $this->trap('quagmire', 'rotating', mapId: 24, activeCount: 1, rotateMinutes: 30, config: ['warning' => 'Здесь трясина.']);
        DB::table('location_trap_hotspots')->insert(['location_trap_id' => $swamp->id, 'location_id' => 11, 'expires_at' => now()->addMinutes(10)]);
        $service = app(TrapService::class);

        $this->assertSame(['Мост гнилой.'], $service->warnings(Location::query()->findOrFail(10)));
        $this->assertSame(['Здесь трясина.'], $service->warnings(Location::query()->findOrFail(11)));
        $this->assertSame([], $service->warnings(Location::query()->findOrFail(12)));
    }

    /**
     * @param  list<int>  $excluded
     * @param  array<string, mixed>  $config
     */
    private function trap(
        string $type,
        string $mode,
        ?int $mapId = null,
        array $excluded = [],
        int $chance = 100,
        int $activeCount = 0,
        int $rotateMinutes = 0,
        array $config = [],
    ): LocationTrap {
        $trap = new LocationTrap;
        $trap->forceFill([
            'type' => $type,
            'mode' => $mode,
            'map_id' => $mapId,
            'excluded_location_ids' => $excluded,
            'trigger_chance' => $chance,
            'active_count' => $activeCount,
            'rotate_minutes' => $rotateMinutes,
            'name' => ['ru' => 'Ловушка'],
            'config' => $config,
            'is_active' => true,
        ])->save();

        return $trap;
    }

    private function user(int $hp): User
    {
        $playerId = DB::table('players')->insertGetId(['user_id' => 1, 'hp_now' => $hp, 'hp_max' => 1000]);
        $user = new User;
        $user->forceFill(['id' => 1, 'player_id' => $playerId]);
        $user->exists = true;

        return $user;
    }

    private function hp(): int
    {
        return (int) DB::table('players')->value('hp_now');
    }
}
