<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Location;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Location\Application\Traps\VeilTrap;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

final class VeilTrapTest extends TestCase
{
    private const CHARM_ID = 900;

    private int $charmCount = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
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
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id')->nullable();
            $table->unsignedBigInteger('dungeon_id')->nullable();
            $table->boolean('is_locked')->default(false);
        });

        // Карта 24: 10 — ловушка, 11 — цель (Омут), 12 — закрытая, 13 — данж, 14 и 15 — обычные. Карта 25 — чужая.
        DB::table('locations')->insert([
            ['id' => 10, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 11, 'map_id' => 25, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 12, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => true],
            ['id' => 13, 'map_id' => 24, 'dungeon_id' => 1, 'is_locked' => false],
            ['id' => 14, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 15, 'map_id' => 24, 'dungeon_id' => null, 'is_locked' => false],
            ['id' => 16, 'map_id' => 25, 'dungeon_id' => null, 'is_locked' => false],
        ]);

        $sheet = new StatSheet;
        $sheet->hpMax = 1000;
        $stats = Mockery::mock(PlayerStatService::class);
        $stats->shouldReceive('resolve')->andReturn($sheet);
        $this->app->instance(PlayerStatService::class, $stats);

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('countByShareItemIds')
            ->andReturnUsing(fn (User $user, array $ids): array => array_fill_keys($ids, $this->charmCount));
        $this->app->instance(BackpackService::class, $backpack);
    }

    public function test_hero_with_charm_passes_untouched(): void
    {
        $this->charmCount = 1;
        $user = $this->user(hp: 800);

        $outcome = app(VeilTrap::class)->resolve($user, $this->trap());

        $this->assertFalse($outcome->stopped);
        $this->assertSame([], $outcome->messages);
        $this->assertSame(800, (int) DB::table('players')->value('hp_now'));
    }

    public function test_without_charm_veil_takes_quarter_of_max_hp_and_throws_to_a_random_plain_location_of_the_map(): void
    {
        $user = $this->user(hp: 800);
        $seen = [];

        for ($i = 0; $i < 40; $i++) {
            DB::table('players')->update(['hp_now' => 800]);
            $outcome = app(VeilTrap::class)->resolve($user, $this->trap());

            $this->assertTrue($outcome->stopped);
            $this->assertFalse($outcome->died);
            $this->assertSame(550, (int) DB::table('players')->value('hp_now'));
            $this->assertStringContainsString('250', (string) $outcome->message());
            $seen[$outcome->redirectLocationId] = true;
        }

        ksort($seen);
        $this->assertSame([14, 15], array_keys($seen));
    }

    public function test_custom_text_and_explicit_map(): void
    {
        $user = $this->user(hp: 800);
        $trap = $this->trap(['map_id' => 25, 'to_location_id' => 11, 'veil_message' => 'Пелена отняла :damage.']);

        $outcome = app(VeilTrap::class)->resolve($user, $trap);

        $this->assertSame(16, $outcome->redirectLocationId);
        $this->assertSame('Пелена отняла 250.', $outcome->message());
    }

    public function test_without_any_suitable_location_hero_is_only_stopped(): void
    {
        $user = $this->user(hp: 800);

        $outcome = app(VeilTrap::class)->resolve($user, $this->trap(['map_id' => 99]));

        $this->assertTrue($outcome->stopped);
        $this->assertNull($outcome->redirectLocationId);
    }

    /** @param array<string, mixed> $config */
    private function trap(array $config = []): LocationTrap
    {
        return (new LocationTrap)->forceFill([
            'location_id' => 10,
            'direction' => 'east',
            'type' => 'veil',
            'name' => ['ru' => 'Пелена Омута'],
            'config' => [
                'to_location_id' => 11,
                'key_share_item_id' => self::CHARM_ID,
                'damage_percent' => 25,
                ...$config,
            ],
            'is_active' => true,
        ]);
    }

    private function user(int $hp): User
    {
        $playerId = DB::table('players')->insertGetId(['user_id' => 1, 'hp_now' => $hp, 'hp_max' => 1000]);
        $user = new User;
        $user->forceFill(['id' => 1, 'player_id' => $playerId]);
        $user->exists = true;

        return $user;
    }
}
