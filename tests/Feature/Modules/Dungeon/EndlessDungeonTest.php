<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Dungeon;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Dungeon\Application\Services\EndlessWaveService;
use App\Modules\Dungeon\Application\UseCases\GetDungeonLeaderboard;
use App\Modules\Dungeon\Application\UseCases\GrantDungeonWeeklyRewards;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Post\Application\UseCases\SendSystemLetter;
use App\Modules\Post\Infrastructure\Persistence\Models\PostLetter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\Support\CreatesBattleFixture;
use Tests\TestCase;

class EndlessDungeonTest extends TestCase
{
    use CreatesBattleFixture;

    private MockInterface $backpack;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBattleTables();
        $this->createEndlessTables();
        $this->seedBattleFixture();
        $this->seedArena();

        $this->backpack = Mockery::mock(BackpackService::class);
        $this->app->instance(BackpackService::class, $this->backpack);
        $chat = Mockery::mock(ChatService::class);
        $chat->shouldIgnoreMissing();
        $this->app->instance(ChatService::class, $chat);
    }

    public function test_wave_spawns_on_outer_cells_with_power_multiplier(): void
    {
        $this->service()->spawnWave($this->root()->dungeon, 1, 3, 1);

        $spawns = MonsterOnLocation::query()->where('dungeon_session_id', 1)->get();
        $this->assertCount(4, $spawns);
        $this->assertFalse($spawns->contains('location_id', 10), 'центр арены должен быть пустым');
        $this->assertSame(['1.100'], $spawns->pluck('power')->map(fn ($v) => number_format((float) $v, 3))->unique()->values()->all());
        $this->assertSame(110, (int) $spawns->first()->hp_max);
    }

    public function test_dungeon_list_displays_only_the_viewers_active_personal_cooldown(): void
    {
        $this->withoutMiddleware();
        $this->freezeSecond();
        app('view')->share('errors', new \Illuminate\Support\ViewErrorBag);
        Schema::table('dungeons', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true);
            $table->string('death_behavior')->default('exit');
            $table->string('cooldown_type')->default('personal');
            $table->unsignedInteger('cooldown_seconds')->default(86400);
        });
        (require database_path('migrations/2026_04_01_000009_create_dungeon_cooldowns_table.php'))->up();
        DB::table('dungeon_sessions')->delete();
        DB::table('dungeon_cooldowns')->insert([
            ['dungeon_id' => 1, 'user_id' => 1, 'available_at' => now()->addSeconds(3723)],
            ['dungeon_id' => 1, 'user_id' => 2, 'available_at' => now()->addHours(5)],
            ['dungeon_id' => 1, 'user_id' => 0, 'available_at' => now()->addHours(6)],
        ]);

        $viewer = $this->economyUser();
        $viewer->player->setRelation('skills', collect());
        $this->actingAs($viewer)->get(route('dungeon.index'))->assertOk()
            ->assertSee('data-dungeon-cooldown="3723"', false)
            ->assertSee('01:02:03')
            ->assertDontSee('data-dungeon-cooldown="18000"', false)
            ->assertDontSee('data-dungeon-cooldown="21600"', false);

        $this->travel(3723)->seconds();
        $this->get(route('dungeon.index'))->assertOk()
            ->assertDontSee('data-dungeon-cooldown=', false)
            ->assertSee(__('Нет активного отката'));
    }

    public function test_monster_relation_returns_scaled_copy_and_keeps_species_intact(): void
    {
        $spawn = MonsterOnLocation::query()->create([
            'location_id' => 11, 'dungeon_session_id' => 1, 'monster_id' => 1,
            'hp_now' => 200, 'hp_max' => 200, 'active' => 1, 'power' => 2, 'chance_power' => 1.5,
        ]);

        DB::table('monsters')->where('id', 1)->update(['min_money' => 50, 'max_money' => 80, 'exp' => 10]);
        $scaled = MonsterOnLocation::query()->with('monster')->findOrFail($spawn->id)->monster;
        $this->assertSame(200, (int) $scaled->hp);
        $this->assertSame(50, (int) $scaled->min_money, 'золото с моба не растёт с силой волны');
        $this->assertSame(80, (int) $scaled->max_money);
        $this->assertSame(20, (int) $scaled->exp, 'опыт растёт');
        $this->assertSame(20.0, (float) $scaled->min_dmg);
        $this->assertSame(30, $scaled->getArmor());
        $this->assertSame(15, $scaled->getDodge());
        $this->assertSame(100, (int) Monster::findOrFail(1)->hp);

        $scaled->respawn_at = now();
        $scaled->save();
        $this->assertSame(100, (int) Monster::findOrFail(1)->hp, 'save() копии не должен писать усиленные статы');

        $scaled->hp = 999;
        $this->expectException(\LogicException::class);
        $scaled->save();
    }

    public function test_cleared_wave_goes_to_pending_gold_and_record_without_checkpoint(): void
    {
        DB::table('dungeon_sessions')->update(['current_wave' => 3]);

        $this->service()->settleIfCleared($this->root());
        $this->service()->settleIfCleared($this->root());

        $session = DungeonSession::findOrFail(1);
        $this->assertSame(3, (int) $session->cleared_wave);
        $this->assertSame(110, (int) $session->pending_gold, '100 × (1 + 0.05 × 2), один раз');
        $this->assertDatabaseHas('dungeon_records', ['dungeon_id' => 1, 'user_id' => 1, 'best_wave' => 3, 'is_group' => 0]);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 100]);
    }

    public function test_wave_with_alive_monsters_is_not_settled(): void
    {
        $this->service()->spawnWave($this->root()->dungeon, 1, 1, 1);

        $this->service()->settleIfCleared($this->root());

        $this->assertSame(0, (int) DungeonSession::findOrFail(1)->cleared_wave);
    }

    public function test_checkpoint_pays_pending_gold_and_grants_chest(): void
    {
        DB::table('dungeon_sessions')->update(['current_wave' => 5, 'cleared_wave' => 4, 'pending_gold' => 400]);
        $this->backpack->shouldReceive('addItemByShareItem')->once()
            ->withArgs(fn (User $user, $item, int $amount): bool => $user->id === 1 && (int) $item->id === 1 && $amount === 1);

        $this->service()->settleIfCleared($this->root());

        $this->assertSame(0, (int) DungeonSession::findOrFail(1)->pending_gold);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 100 + 400 + 120]);
    }

    public function test_every_floor_reward_drops_outside_checkpoint_without_paying_gold(): void
    {
        DB::table('dungeon_checkpoint_rewards')->insert(['dungeon_id' => 1, 'every_waves' => 1, 'wave_from' => 1, 'share_item_id' => 1, 'amount' => 1, 'drop_chance' => 100]);
        DB::table('dungeon_sessions')->update(['current_wave' => 3]);
        $this->backpack->shouldReceive('addItemByShareItem')->once()
            ->withArgs(fn (User $user, $item, int $amount): bool => $user->id === 1 && (int) $item->id === 1 && $amount === 1);

        $this->service()->settleIfCleared($this->root());

        $this->assertSame(110, (int) DungeonSession::findOrFail(1)->pending_gold);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 100]);
    }

    public function test_next_wave_requires_center_and_cleared_wave(): void
    {
        $user = User::findOrFail(1);
        DB::table('users')->where('id', 1)->update(['location_id' => 11]);
        try {
            $this->service()->startNextWave($this->root(), $user->fresh());
            $this->fail('вне центра волну начинать нельзя');
        } catch (RuntimeException) {
        }

        DB::table('users')->where('id', 1)->update(['location_id' => 10]);
        $this->service()->spawnWave($this->root()->dungeon, 1, 1, 1);
        try {
            $this->service()->startNextWave($this->root(), $user->fresh());
            $this->fail('незачищенная волна не пускает дальше');
        } catch (RuntimeException) {
        }

        MonsterOnLocation::query()->update(['active' => 0]);
        $this->assertSame(2, $this->service()->startNextWave($this->root(), $user->fresh()));
        $this->assertSame(2, (int) DungeonSession::findOrFail(1)->current_wave);
        $this->assertSame(4, MonsterOnLocation::query()->where('active', 1)->count());
    }

    public function test_boss_gets_extra_power_on_top_of_wave_multiplier(): void
    {
        DB::table('monsters')->insert(['id' => 2, 'name' => 'Страж Колодца', 'hp' => 100, 'is_boss' => true]);
        DB::table('dungeon_wave_pools')->insert(['dungeon_id' => 1, 'wave_from' => 1, 'monster_id' => 2, 'weight' => 1, 'is_boss' => true]);

        $this->service()->spawnWave($this->root()->dungeon, 1, 10, 1);

        $boss = MonsterOnLocation::query()->where('monster_id', 2)->firstOrFail();
        $mob = MonsterOnLocation::query()->where('monster_id', 1)->firstOrFail();
        $this->assertSame('1.450', number_format((float) $mob->power, 3));
        $this->assertSame('1.885', number_format((float) $boss->power, 3), '1.45 × (1 + 0.03 × 10)');
        $this->assertSame(189, (int) $boss->hp_max);
    }

    public function test_next_wave_hides_leftover_loot_of_previous_floor(): void
    {
        DB::table('users')->where('id', 1)->update(['location_id' => 10]);
        DB::table('items')->insert([['id' => 901, 'share_item_id' => 1], ['id' => 902, 'share_item_id' => 1]]);
        DB::table('item_on_locations')->insert([
            ['item_id' => 901, 'location_id' => 11, 'dungeon_session_id' => 1, 'expires_at' => null],
            ['item_id' => 902, 'location_id' => 2, 'dungeon_session_id' => null, 'expires_at' => null],
        ]);
        DB::table('dungeon_sessions')->update(['current_wave' => 1, 'cleared_wave' => 1]);

        $this->service()->startNextWave($this->root(), User::findOrFail(1));

        $this->assertNotNull(DB::table('item_on_locations')->where('item_id', 901)->value('expires_at'), 'дроп своего похода исчезает');
        $this->assertNull(DB::table('item_on_locations')->where('item_id', 902)->value('expires_at'), 'дроп вне арены не трогаем');
    }

    public function test_exit_pays_pending_gold_only_between_waves(): void
    {
        DB::table('dungeon_sessions')->update(['current_wave' => 3, 'cleared_wave' => 2, 'pending_gold' => 300]);
        $this->service()->payOutOnExit(DungeonSession::findOrFail(1), User::findOrFail(1));
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 100]);

        DB::table('dungeon_sessions')->update(['cleared_wave' => 3]);
        $this->service()->payOutOnExit(DungeonSession::findOrFail(1), User::findOrFail(1));
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 400]);
    }

    public function test_monster_count_grows_and_caps(): void
    {
        $dungeon = $this->root()->dungeon;
        $this->assertSame(4, $this->service()->monstersForWave($dungeon, 1, 1));
        $this->assertSame(5, $this->service()->monstersForWave($dungeon, 6, 1));
        $this->assertSame(10, $this->service()->monstersForWave($dungeon, 200, 1));
        $this->assertSame(6, $this->service()->monstersForWave($dungeon, 1, 2));
    }

    public function test_weekly_rewards_go_to_top_places_once_and_skip_low_floors(): void
    {
        $now = CarbonImmutable::parse('2026-12-14 00:30:00');
        $lastWeek = '2026-12-07';
        $this->insertRecord(1, $lastWeek, 15, '2026-12-08 10:00:00');
        $this->insertRecord(2, $lastWeek, 15, '2026-12-09 10:00:00');
        $this->insertRecord(3, $lastWeek, 8, '2026-12-08 09:00:00');
        $this->insertRecord(3, '2026-12-14', 40, '2026-12-14 00:10:00');

        $this->backpack->shouldReceive('addItemByShareItem')->once()
            ->withArgs(fn (User $user, $item, int $amount): bool => $user->id === 1 && $amount === 3);
        $this->backpack->shouldReceive('addItemByShareItem')->once()
            ->withArgs(fn (User $user, $item, int $amount): bool => $user->id === 2 && $amount === 2);

        // Копия уведомления о награде приходит на почту — по письму на каждого призёра, на его языке.
        // Язык письма берётся из настроек игрока; без записи — язык по умолчанию (ru).
        Schema::create('user_game_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->json('settings')->nullable();
            $table->timestamps();
        });
        $letters = [];
        $mail = Mockery::mock(SendSystemLetter::class);
        $mail->shouldReceive('notify')->andReturnUsing(function (int $userId, string $subject, string $text) use (&$letters) {
            $letters[] = [$userId, $subject, $text];

            return new PostLetter;
        });
        $this->app->instance(SendSystemLetter::class, $mail);

        $this->assertSame(2, app(GrantDungeonWeeklyRewards::class)->execute($now));
        $this->assertSame(0, app(GrantDungeonWeeklyRewards::class)->execute($now), 'повторный запуск ничего не выдаёт');

        $this->assertSame([1, 2], array_column($letters, 0));
        $this->assertStringContainsString('1 место', $letters[0][2]);
        $this->assertStringContainsString('×3', $letters[0][2]);

        $this->assertDatabaseHas('users', ['id' => 1, 'diamond' => 105]);
        $this->assertDatabaseHas('users', ['id' => 2, 'diamond' => 103]);
        $this->assertDatabaseHas('users', ['id' => 3, 'diamond' => 100]);
        $this->assertDatabaseHas('dungeon_records', ['user_id' => 1, 'week_start' => $lastWeek, 'reward_place' => 1]);
        $this->assertDatabaseHas('dungeon_records', ['user_id' => 2, 'week_start' => $lastWeek, 'reward_place' => 2]);
        $this->assertDatabaseHas('dungeon_records', ['user_id' => 3, 'week_start' => $lastWeek, 'reward_place' => null]);
    }

    public function test_leaderboard_shows_week_top_my_place_and_prizes(): void
    {
        $now = CarbonImmutable::parse('2026-12-10 12:00:00');
        // Подсказки предметов требуют полную схему share_items — здесь проверяем только алмазы и места.
        DB::table('dungeon_weekly_rewards')->update(['share_item_id' => null]);
        $this->insertRecord(1, '2026-12-07', 12, '2026-12-08 10:00:00');
        $this->insertRecord(2, '2026-12-07', 20, '2026-12-09 10:00:00');
        $this->insertRecord(3, '2026-12-07', 12, '2026-12-07 10:00:00');
        $this->insertRecord(1, '2026-11-30', 30, '2026-12-01 10:00:00');

        $board = app(GetDungeonLeaderboard::class)->execute(Dungeon::findOrFail(1), 1, $now);

        $this->assertNotNull($board);
        $this->assertSame([2, 3, 1], array_map(fn ($row): int => $row->userId, $board->weekTop));
        $this->assertSame(3, $board->myPlace, 'при равном этаже выше тот, кто раньше');
        $this->assertSame(12, $board->myWeeklyBest);
        $this->assertSame(30, $board->myAllTimeBest);
        $this->assertSame([1], array_map(fn ($row): int => $row->userId, $board->lastWeekTop));
        $this->assertSame([5, 3, 2], array_map(fn ($prize): int => $prize->diamond, $board->prizes));
        $this->assertNull($board->prizes[0]->itemId);
        $this->assertSame('', $board->itemTooltipScript);
    }

    private function insertRecord(int $userId, string $weekStart, int $wave, string $achievedAt): void
    {
        DB::table('dungeon_records')->insert([
            'dungeon_id' => 1, 'user_id' => $userId, 'week_start' => $weekStart, 'is_group' => false,
            'best_wave' => $wave, 'party_size' => 1, 'achieved_at' => $achievedAt,
        ]);
    }

    private function service(): EndlessWaveService
    {
        return app(EndlessWaveService::class);
    }

    private function root(): DungeonSession
    {
        return DungeonSession::with('dungeon')->findOrFail(1);
    }

    private function createEndlessTables(): void
    {
        Schema::table('dungeons', function (Blueprint $table): void {
            $table->boolean('is_endless')->default(false);
            $table->decimal('power_per_wave', 6, 3)->default(0.05);
            $table->decimal('chance_per_wave', 6, 3)->default(0.03);
            $table->integer('wave_monsters_base')->default(4);
            $table->integer('wave_monsters_step')->default(5);
            $table->integer('wave_monsters_max')->default(10);
            $table->integer('wave_monsters_per_extra_player')->default(2);
            $table->integer('checkpoint_every')->default(5);
            $table->integer('boss_every')->default(10);
            $table->integer('wave_gold_base')->default(0);
            $table->integer('weekly_reward_min_wave')->default(10);
        });
        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            $table->integer('cleared_wave')->default(0);
            $table->integer('pending_gold')->default(0);
        });
        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->unsignedBigInteger('world_event_run_id')->nullable();
            $table->integer('current_phase')->default(0);
            $table->decimal('power', 8, 3)->default(1);
            $table->decimal('chance_power', 8, 3)->default(1);
        });
        Schema::table('monsters', function (Blueprint $table): void {
            foreach (['armor', 'dodge', 'critical', 'magic_attack', 'magic_resistance', 'exp', 'min_money', 'max_money', 'lvl'] as $column) {
                $table->integer($column)->default(0);
            }
            $table->double('min_dmg')->default(0);
            $table->double('max_dmg')->default(0);
            $table->timestamp('respawn_at')->nullable();
        });
        Schema::create('dungeon_wave_pools', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dungeon_id');
            $table->integer('wave_from')->default(1);
            $table->integer('wave_to')->nullable();
            $table->unsignedBigInteger('monster_id');
            $table->integer('weight')->default(1);
            $table->boolean('is_boss')->default(false);
            $table->integer('aggression')->nullable();
            $table->timestamps();
        });
        Schema::create('dungeon_checkpoint_rewards', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dungeon_id');
            $table->integer('every_waves')->default(5);
            $table->integer('wave_from')->default(1);
            $table->integer('wave_to')->nullable();
            $table->unsignedBigInteger('share_item_id');
            $table->integer('amount')->default(1);
            $table->float('drop_chance')->default(100);
            $table->timestamps();
        });
        Schema::create('dungeon_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dungeon_id');
            $table->unsignedBigInteger('user_id');
            $table->date('week_start');
            $table->boolean('is_group')->default(false);
            $table->integer('best_wave')->default(0);
            $table->integer('party_size')->default(1);
            $table->dateTime('achieved_at');
            $table->integer('reward_place')->nullable();
            $table->dateTime('rewarded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('dungeon_weekly_rewards', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dungeon_id');
            $table->boolean('is_group')->default(false);
            $table->integer('place');
            $table->unsignedBigInteger('share_item_id')->nullable();
            $table->integer('amount')->default(0);
            $table->integer('diamond')->default(0);
            $table->timestamps();
        });
    }

    private function seedArena(): void
    {
        DB::table('monster_on_locations')->delete();
        DB::table('monsters')->where('id', 1)->update(['hp' => 100, 'min_dmg' => 10, 'max_dmg' => 20, 'armor' => 15, 'dodge' => 10]);
        $cells = [];
        for ($id = 10; $id <= 18; $id++) {
            $cells[] = ['id' => $id, 'dungeon_id' => 1];
        }
        DB::table('locations')->insert($cells);
        DB::table('dungeons')->insert([
            'id' => 1, 'name' => json_encode(['ru' => 'Колодец']), 'type' => 'survival', 'is_endless' => true,
            'first_location_id' => 10, 'return_location_id' => 2, 'wave_gold_base' => 100,
        ]);
        DB::table('dungeon_sessions')->insert(['id' => 1, 'dungeon_id' => 1, 'user_id' => 1, 'current_wave' => 1]);
        DB::table('dungeon_wave_pools')->insert(['dungeon_id' => 1, 'wave_from' => 1, 'monster_id' => 1, 'weight' => 1]);
        DB::table('dungeon_checkpoint_rewards')->insert(['dungeon_id' => 1, 'every_waves' => 5, 'wave_from' => 5, 'share_item_id' => 1, 'amount' => 1]);
        DB::table('dungeon_weekly_rewards')->insert([
            ['dungeon_id' => 1, 'is_group' => false, 'place' => 1, 'share_item_id' => 1, 'amount' => 3, 'diamond' => 5],
            ['dungeon_id' => 1, 'is_group' => false, 'place' => 2, 'share_item_id' => 1, 'amount' => 2, 'diamond' => 3],
            ['dungeon_id' => 1, 'is_group' => false, 'place' => 3, 'share_item_id' => 1, 'amount' => 1, 'diamond' => 2],
        ]);
    }
}
