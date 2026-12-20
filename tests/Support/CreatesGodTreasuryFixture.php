<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;

/**
 * Сокровищница богов в SQLite: карта 1 обычной редкости — подземелье 9, сетка 3×3 (локации 101–109,
 * дверь 105); общий зал в подземелье 10: вход 110, клетки 111 и 112,
 * Искра (share_item 50), руны обычной редкости (51 → 52), сундук 53, ключи 61–64,
 * печати на 102 (север), 106 (восток), 108 (юг), 104 (запад). Игрок 1 стоит на локации 1.
 */
trait CreatesGodTreasuryFixture
{
    use CreatesBattleFixture;

    private function setUpGodTreasury(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBattleTables();
        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            $table->unsignedBigInteger('return_location_id')->nullable();
            $table->timestamp('entered_at')->nullable();
        });
        Schema::table('dungeons', fn (Blueprint $table) => $table->boolean('is_endless')->default(false));
        Schema::table('share_items', function (Blueprint $table): void {
            $table->boolean('is_use')->default(false);
            $table->unsignedBigInteger('rarity')->nullable();
        });
        Schema::create('share_item_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('effect_type', 32)->nullable();
            $table->integer('value')->default(0);
            $table->string('value_type')->default('flat');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedBigInteger('target_share_item_id')->nullable();
            $table->unsignedBigInteger('reputation_id')->nullable();
            $table->timestamps();
        });
        Schema::create('share_item_has_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_item_id');
            $table->unsignedBigInteger('share_item_id');
            $table->integer('min_count');
            $table->integer('max_count');
            $table->float('drop_chance');
            $table->timestamps();
        });
        Schema::create('item_in_chest', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('chest_id');
            $table->unsignedBigInteger('item_id');
            $table->integer('count')->default(1);
            $table->timestamps();
        });
        Schema::create('lockpicking_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
        });
        (require database_path('migrations/2026_12_19_120000_create_god_treasury_tables.php'))->up();
        (require database_path('migrations/2026_12_19_130000_add_god_treasury_maps.php'))->up();
        (require database_path('migrations/2026_12_20_100000_god_treasury_chests_on_locations.php'))->up();
        $this->seedBattleFixture();
        DB::table('monster_on_locations')->delete();
        Event::fake([UserLocationChanged::class]);
        $this->app->instance(DetentionService::class, Mockery::mock(DetentionService::class, fn ($mock) => $mock->shouldReceive('blockLeaving')->andReturn(null)->byDefault()));

        DB::table('dungeons')->insert([
            ['id' => 9, 'name' => json_encode(['ru' => 'Сокровищница богов']), 'type' => 'linear', 'first_location_id' => 105, 'return_location_id' => 6],
            ['id' => 10, 'name' => json_encode(['ru' => 'Зал сокровищ']), 'type' => 'linear', 'first_location_id' => 110, 'return_location_id' => 6],
        ]);
        $locations = [['id' => 6, 'dungeon_id' => null]];
        for ($id = 101; $id <= 109; $id++) {
            $locations[] = ['id' => $id, 'dungeon_id' => 9];
        }
        // Зал: вход 110 и ещё две клетки 111, 112, где прячутся сундуки.
        foreach ([110, 111, 112] as $id) {
            $locations[] = ['id' => $id, 'dungeon_id' => 10];
        }
        DB::table('locations')->insert($locations);

        $item = fn (int $id, string $name, bool $stackable = true, string $type = 'resource'): array => ['id' => $id, 'name' => json_encode(['ru' => $name, 'uk' => $name]), 'is_stackable' => $stackable, 'type' => $type];
        DB::table('share_items')->insert([
            $item(50, 'Искра'),
            $item(51, 'Руна богов (обычная)'),
            $item(52, 'Заряженная руна богов (обычная)', false),
            $item(53, 'Сундук Сокровищницы (обычный)', false, 'chest'),
            $item(61, 'Костяной ключ', false, 'key'),
            $item(62, 'Золотой ключ', false, 'key'),
            $item(63, 'Кровавый ключ', false, 'key'),
            $item(64, 'Лунный ключ', false, 'key'),
        ]);
        // В сундуке всегда 2 Искры.
        DB::table('share_item_has_items')->insert(['parent_item_id' => 53, 'share_item_id' => 50, 'min_count' => 2, 'max_count' => 2, 'drop_chance' => 100]);
        DB::table('share_item_effects')->insert([
            ['share_item_id' => 51, 'effect_type' => 'charge_god_rune'],
            ['share_item_id' => 52, 'effect_type' => 'open_god_treasury'],
        ]);
        DB::table('god_treasury_settings')->insert([
            'hall_location_id' => 110, 'spark_share_item_id' => 50,
            'extension_seconds' => 30, 'extension_chance_percent' => 0,
        ]);
        DB::table('god_treasury_tiers')->insert([
            'id' => 1, 'rune_share_item_id' => 51, 'charged_share_item_id' => 52, 'chest_share_item_id' => 53,
            'spark_cost' => 5, 'keys_phase_seconds' => 900, 'hall_seconds' => 120, 'chest_count' => 8,
        ]);
        foreach ([61, 62, 63, 64] as $id) {
            DB::table('god_treasury_keys')->insert(['share_item_id' => $id]);
        }
        DB::table('god_treasury_maps')->insert(['id' => 1, 'tier_id' => 1, 'dungeon_id' => 9, 'door_location_id' => 105, 'is_active' => true]);
        foreach ([1 => 102, 2 => 106, 3 => 108, 4 => 104] as $id => $location) {
            DB::table('god_treasury_mechanism_slots')->insert(['id' => $id, 'map_id' => 1, 'location_id' => $location, 'name' => json_encode(['ru' => 'Печать '.$id])]);
        }
    }

    /**
     * Поход игрока 1 без случайности: печать 1 (102) ← ключ 61, 2 (106) ← 62, 3 (108) ← 63, 4 (104) ← 64.
     *
     * @param  list<int>  $openedSlots
     */
    private function startRun(string $phase = 'keys', int $secondsLeft = 600, array $openedSlots = [], int $locationId = 101): int
    {
        $sessionId = (int) DB::table('dungeon_sessions')->insertGetId([
            'dungeon_id' => 9, 'user_id' => 1, 'return_location_id' => 1, 'expires_at' => now()->addSeconds($secondsLeft),
        ]);
        $runId = (int) DB::table('god_treasury_runs')->insertGetId([
            'user_id' => 1, 'dungeon_session_id' => $sessionId, 'tier_id' => 1, 'map_id' => 1, 'phase' => $phase, 'phase_ends_at' => now()->addSeconds($secondsLeft),
        ]);
        foreach ([1 => 61, 2 => 62, 3 => 63, 4 => 64] as $slot => $key) {
            DB::table('god_treasury_run_mechanisms')->insert([
                'run_id' => $runId, 'slot_id' => $slot, 'key_share_item_id' => $key,
                'opened_at' => in_array($slot, $openedSlots, true) ? now() : null,
            ]);
        }
        DB::table('users')->where('id', 1)->update(['location_id' => $locationId]);

        return $runId;
    }

    /** Кладёт предмет в рюкзак игрока; возвращает id предмета (items.id). */
    private function giveItem(int $shareItemId, int $count = 1, int $userId = 1): int
    {
        $itemId = (int) DB::table('items')->insertGetId(['share_item_id' => $shareItemId]);
        DB::table('backpacks')->insert(['user_id' => $userId, 'item_id' => $itemId, 'count' => $count]);

        return $itemId;
    }

    private function backpackCount(int $shareItemId, int $userId = 1): int
    {
        return (int) DB::table('backpacks')->join('items', 'items.id', '=', 'backpacks.item_id')
            ->where('backpacks.user_id', $userId)->where('items.share_item_id', $shareItemId)->sum('backpacks.count');
    }

    private function treasuryUser(int $id = 1): User
    {
        return User::without('player')->findOrFail($id);
    }
}
