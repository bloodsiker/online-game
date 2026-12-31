<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Battle;

use App\Modules\Battle\Application\Services\Battle\BattleService;
use App\Modules\Battle\Application\Services\Battle\PlayerAttackInitiator;
use App\Modules\Battle\Application\Services\Combat\FightOrchestrator;
use App\Modules\Battle\Application\UseCases\RunAway;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Dungeon\Application\Services\DungeonCoordinator;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Location\Application\UseCases\MoveToLocation;
use App\Modules\Location\Application\UseCases\PassThroughGate;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Application\Services\PlayerStatService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BattleTestDoubles;
use Tests\Support\CreatesBattleFixture;
use Tests\TestCase;

class BattleTransactionsTest extends TestCase
{
    use CreatesBattleFixture;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBattleTables();
        (require database_path('migrations/2026_11_23_000001_add_training_dummy_and_fatigue.php'))->up();
        Schema::table('monsters', fn (Blueprint $table) => $table->unsignedBigInteger('required_active_effect_id')->nullable());
        Schema::create('player_active_effects', function (Blueprint $table): void {
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('effect_id');
            $table->timestamp('expires_at')->nullable();
        });
        $this->seedBattleFixture();
        BattleTestDoubles::bind();
        Auth::setUser($this->economyUser());
    }

    private function enter(int $userId = 1): int
    {
        Auth::setUser($this->economyUser($userId));

        return app(BattleService::class)->attackMonster(Location::findOrFail(1), 1)->id;
    }

    public function test_both_entry_paths_reuse_battle_and_participant_rows(): void
    {
        $id = $this->enter();
        $this->assertSame($id, app(PlayerAttackInitiator::class)->attack(Location::findOrFail(1), 1)->id);
        $this->assertSame($id, $this->enter(2));
        $this->assertDatabaseCount('battles', 1);
        $this->assertSame(1, DB::table('battle_details')->where('user_id', 1)->count());
        $this->assertSame(1, DB::table('battle_details')->whereNotNull('location_monster_id')->count());
        $this->assertSame(3, DB::table('battle_rounds')->distinct()->count('round_number'));
        $this->assertDatabaseHas('battles', ['id' => $id, 'rounds' => 0]);
    }

    public function test_training_dummy_battle_is_personal_for_each_player(): void
    {
        DB::table('monsters')->where('id', DB::table('monster_on_locations')->where('id', 1)->value('monster_id'))
            ->update(['is_training_dummy' => true]);

        $first = $this->enter();
        $second = $this->enter(2);

        $this->assertNotSame($first, $second);
        $this->assertSame($first, $this->enter(), 'повторное нападение — в свой же бой');
        $this->assertDatabaseCount('battles', 2);
        $this->assertSame(1, DB::table('battle_details')->where('battle_id', $first)->whereNotNull('user_id')->count());
        $this->assertSame(1, DB::table('battle_details')->where('battle_id', $second)->whereNotNull('user_id')->count());
        $this->assertSame(2, DB::table('battle_details')->where('location_monster_id', 1)->count());
    }

    public function test_entry_rechecks_current_location_and_dungeon_scope(): void
    {
        DB::table('users')->where('id', 1)->update(['location_id' => 2]);
        $this->assertNull(app(BattleService::class)->attackMonster(Location::findOrFail(1), 1));
        DB::table('users')->where('id', 1)->update(['location_id' => 1]);
        DB::table('monster_on_locations')->update(['dungeon_session_id' => 5]);
        $this->assertNull(app(BattleService::class)->attackMonster(Location::findOrFail(1), 1));
        $this->assertDatabaseCount('battles', 0);
    }

    public function test_attacking_unavailable_monster_returns_to_location(): void
    {
        $this->withoutMiddleware();
        DB::table('monster_on_locations')->where('id', 1)->update(['active' => 0]);

        $this->post(route('fight.attack.monster', ['id' => 1]))
            ->assertRedirect(route('location'))
            ->assertSessionHas('message', __('Этот противник больше недоступен.'));

        $this->assertDatabaseCount('battles', 0);
    }

    private function prepareBattlePage(): void
    {
        $this->mock(PlayerStatService::class)->shouldReceive('resolve')->andReturn(new StatSheet);
        Schema::create('player_equipments', fn (Blueprint $table) => $table->unsignedBigInteger('player_id'));
        Schema::create('user_game_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id');
            $table->json('settings');
        });
        Schema::create('magic_skills', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_passive')->default(false);
        });
        Schema::create('player_magic_skills', function (Blueprint $table): void {
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('magic_skill_id');
            $table->boolean('is_equipped')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamp('cooldown_end_at')->nullable();
        });

        Auth::user()->player->setRelation('skills', collect());
    }

    public function test_training_summary_stays_out_of_the_round_log_on_attacks_and_reload(): void
    {
        $this->withoutMiddleware()->withoutExceptionHandling();
        DB::table('monsters')->update(['is_training_dummy' => true]);
        $battleId = $this->enter();
        $this->prepareBattlePage();

        $pageUrl = route('fight', $battleId);
        $this->getJson($pageUrl)->assertOk()->assertJsonPath('battle.trainingHtml', '');

        $url = route('fight.attack', ['id' => $battleId, 'monsterId' => 1, 'action' => 0]);
        $attack = $this->postJson($url)->assertOk()->assertJsonPath('battle.round.number', 1);
        $title = __('Статистика тренировки');
        $summary = $attack->json('battle.trainingHtml');

        $this->assertSame(1, substr_count($summary, $title));
        $this->assertMatchesRegularExpression('/Увороты<\/td><td[^>]*>1<\/td>/u', $summary);
        $this->assertStringNotContainsString($title, $attack->json('battle.round.html'));
        $this->postJson($url)->assertOk()->assertJsonPath('redirect', $pageUrl);
        $reloaded = $this->getJson($pageUrl)->assertOk()->json('battle.trainingHtml');
        $this->assertSame(1, substr_count($reloaded, $title));
        $this->assertMatchesRegularExpression('/Увороты<\/td><td[^>]*>1<\/td>/u', $reloaded);
    }

    public function test_attack_json_updates_the_round_and_removes_a_killed_target(): void
    {
        $this->withoutMiddleware()->withoutExceptionHandling();
        $battleId = $this->enter();
        $this->prepareBattlePage();

        $this->get(route('fight', $battleId))->assertOk()->assertViewIs('battle::index')
            ->assertSee('id="battle-data"', false)
            ->assertSee('"nextRound":1', false);

        $url = route('fight.attack', ['id' => $battleId, 'monsterId' => 1, 'action' => 0]);
        $this->postJson($url)->assertOk()
            ->assertJsonPath('battle.active', true)
            ->assertJsonPath('battle.target.hp.current', 10)
            ->assertJsonPath('battle.enemies.0.hp.current', 10)
            ->assertJsonPath('battle.round.number', 1);

        $this->postJson($url)->assertOk()->assertJsonPath('redirect', route('fight', $battleId));
        $this->assertDatabaseCount('battle_rounds', 2);

        Cache::forget('cd:fight:1');
        $this->postJson($url)->assertOk()
            ->assertJsonPath('battle.active', false)
            ->assertJsonPath('battle.target', null)
            ->assertJsonPath('battle.enemies', [])
            ->assertJsonPath('battle.round.number', 2)
            ->assertJsonPath('battle.urls.exit', route('location'));
        $this->assertDatabaseHas('battles', ['id' => $battleId, 'rounds' => 2]);
    }

    public function test_movement_and_gate_show_attack_notice_before_opening_battle(): void
    {
        $this->withoutMiddleware()->withoutExceptionHandling();
        $battleId = $this->enter(2);
        $user = $this->economyUser();
        $user->player->setRelation('skills', collect());
        Auth::setUser($user);

        $this->mock(MoveToLocation::class)->shouldReceive('execute')->twice()->with($user, 'east');
        $this->mock(PassThroughGate::class)->shouldReceive('execute')->twice()->with($user, 1);
        $this->mock(PlayerStatService::class)->shouldReceive('resolve')->times(5)->andReturn(new StatSheet);
        Schema::table('players', fn (Blueprint $table) => $table->boolean('is_main')->default(true));
        Schema::table('locations', fn (Blueprint $table) => $table->unsignedBigInteger('map_id')->nullable());
        Schema::table('effects', fn (Blueprint $table) => $table->string('slug')->nullable());
        Schema::create('player_skills', fn (Blueprint $table) => $table->unsignedBigInteger('player_id'));
        (require database_path('migrations/2026_07_22_000000_create_location_gates_table.php'))->up();

        $location = Location::findOrFail(1);
        $location->setRelation('npcs', collect())->setRelation('structures', collect());
        $repository = $this->mock(LocationReadRepository::class);
        $repository->shouldReceive('findLocationOrFail')->times(5)->with(1)->andReturn($location);
        $repository->shouldReceive('findDungeonSessionByUserId')->times(4)->with($user->id)->andReturnNull();
        $repository->shouldReceive('getMonstersOnLocation', 'getLocationUsers')->with(1, $user)->andReturn(collect());
        $repository->shouldReceive('countItemsOnLocation')->times(4)->with($user, 1)->andReturn(0);

        $views = app('view');
        $views->getDispatcher()->forget('composing: location::index');
        $views->getDispatcher()->forget('composing: location::context');
        $views->share(['resumableTrade' => null, 'locationEvents' => []]);

        // Надпись «Вы атакованы!» рисует Vue по флагу hasBattle из данных страницы.
        $this->assertStringContainsString("t('Вы атакованы!')", file_get_contents(resource_path('js/location/LocationScene.vue')));
        $arrival = route('location', ['arrival' => 1]);
        foreach ([route('move-to', ['direction' => 'east']), route('gate-pass', ['gateId' => 1])] as $url) {
            Cache::forget('cd:move:'.$user->id);
            $this->post($url)->assertStatus(303)->assertRedirect($arrival);
            $this->get($arrival)->assertOk()->assertViewIs('location::index')
                ->assertSee('"hasBattle":true,"battleUrl":"'.route('fight', ['id' => $battleId]).'"', false);

            Cache::forget('cd:move:'.$user->id);
            $this->postJson($url)->assertOk()
                ->assertJsonPath('scene.hasBattle', true)
                ->assertJsonPath('scene.battleUrl', route('fight', ['id' => $battleId]))
                ->assertJsonStructure(['scene' => ['users', 'playerFrame'], 'contextHtml', 'message']);
        }

        $this->get(route('location'))->assertRedirect(route('fight', ['id' => $battleId]));
        $this->assertDatabaseHas('battle_details', ['battle_id' => $battleId, 'user_id' => $user->id, 'status' => 1]);
        $this->assertDatabaseCount('battles', 1);
        $this->assertDatabaseCount('battle_rounds', 2);
        $this->assertDatabaseHas('battles', ['id' => $battleId, 'rounds' => 0]);
    }

    public function test_fountain_requires_current_location_and_refuses_healing_during_battle(): void
    {
        $this->withoutMiddleware();
        Schema::table('structures', fn (Blueprint $table) => $table->boolean('is_active')->default(true));
        DB::table('structures')->where('id', 1)->update(['type' => 'heal', 'location_id' => 2]);
        $url = route('heal', 1);
        $this->postJson($url)->assertForbidden();

        DB::table('structures')->where('id', 1)->update(['location_id' => 1]);
        $this->enter();
        $hp = DB::table('players')->where('id', 1)->value('hp_now');
        $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('heal');
        $this->assertEquals($hp, DB::table('players')->where('id', 1)->value('hp_now'));
    }

    public function test_failed_escape_takes_a_hit_and_stays_in_the_battle(): void
    {
        $id = $this->enter();
        BattleTestDoubles::bind(escape: false, monsterDamage: 7);
        $result = app(RunAway::class)->execute($this->economyUser(), $id);
        $this->assertNotNull($result);
        $round = $result->getBattleRound();
        $this->assertSame(1, (int) $round->round_number);
        $this->assertStringContainsString('Вы попытались бежать', $round->action);
        $this->assertStringContainsString('Ответный удар монстра.', $round->action);
        $this->assertDatabaseHas('players', ['id' => 1, 'hp_now' => 93]);
        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'hp_now' => 20]);
        $this->assertDatabaseHas('battle_round_hits', ['battle_round_id' => $round->id, 'participant_type' => 'monster', 'participant_id' => 1]);
        // Мана игрока после хода пишется только в его строку — для полосы маны в логе.
        $this->assertNotNull(DB::table('battle_round_hits')->where(['battle_round_id' => $round->id, 'participant_type' => 'user'])->value('mp_after'));
        $this->assertNull(DB::table('battle_round_hits')->where(['battle_round_id' => $round->id, 'participant_type' => 'monster'])->value('mp_after'));
        $this->assertDatabaseHas('users', ['id' => 1, 'location_id' => 1]);
        $this->assertDatabaseHas('battle_details', ['battle_id' => $id, 'user_id' => 1, 'status' => 1]);
    }

    public function test_successful_escape_finishes_only_its_battle_and_replay_cannot_move_player_again(): void
    {
        $id = $this->enter();
        DB::table('battles')->insert(['id' => 99, 'location_id' => 2]);
        DB::table('battle_details')->insert(['battle_id' => 99, 'user_id' => 2]);
        BattleTestDoubles::bind(monsterDamage: 7);
        $this->assertNull(app(RunAway::class)->execute($this->economyUser(), $id));
        $this->assertDatabaseHas('players', ['id' => 1, 'hp_now' => 100]);
        $this->assertDatabaseHas('battles', ['id' => $id, 'status' => 0]);
        $this->assertDatabaseHas('battles', ['id' => 99, 'status' => 1]);
        $this->assertDatabaseHas('users', ['id' => 1, 'location_id' => 2]);
        $this->expectException(HttpException::class);
        app(RunAway::class)->execute($this->economyUser(), $id);
    }

    public function test_participants_panel_counts_only_living_opponents(): void
    {
        $id = $this->enter();
        DB::table('monster_on_locations')->insert(['id' => 2, 'monster_id' => 1, 'location_id' => 1, 'hp_now' => 0, 'active' => 0]);
        DB::table('battle_details')->insert(['battle_id' => $id, 'location_monster_id' => 2, 'status' => 0]);
        $battle = Battle::with('detailsWithMonsters.locationMonster.monster')->findOrFail($id);
        $battle->setRelation('detailsWithUsers', collect());

        $this->view('battle::partials.side_panel', ['battle' => $battle, 'randomAttackedMonster' => null])
            ->assertSeeText(__('Противники').' (1)')
            ->assertDontSeeText(__('Противники').' (2)');
    }

    public function test_outsider_cannot_escape_through_someone_elses_battle(): void
    {
        $id = $this->enter();
        $this->expectException(HttpException::class);
        try {
            app(RunAway::class)->execute($this->economyUser(2), $id);
        } finally {
            $this->assertDatabaseHas('users', ['id' => 2, 'location_id' => 1]);
            $this->assertDatabaseCount('battle_rounds', 1);
        }
    }

    public function test_attack_uses_current_hp_and_records_damage_without_overkill(): void
    {
        $id = $this->enter();
        app(FightOrchestrator::class)->attack($id, 1, 0);
        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'hp_now' => 10]);
        app(FightOrchestrator::class)->attack($id, 1, 0);
        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'hp_now' => 0, 'active' => 0]);
        $this->assertSame(20, (int) DB::table('battle_monster_damage')->sum('damage'));
        $this->assertDatabaseCount('battle_test_kills', 1);
    }

    public function test_round_text_is_stored_once_in_hits_not_duplicated_in_the_round(): void
    {
        $id = $this->enter();
        $fight = app(FightOrchestrator::class)->attack($id, 1, 0);

        $round = DB::table('battle_rounds')->where('battle_id', $id)->orderByDesc('id')->first();
        $hits = DB::table('battle_round_hits')->where('battle_round_id', $round->id)->orderBy('id')->pluck('action');

        $this->assertNotEmpty($hits, 'удары записаны');
        $this->assertSame('', (string) $round->action, 'текст раунда в базе не дублируется');
        $this->assertSame($hits->implode(''), $fight->getBattleRound()->fullAction());
        $this->assertNotSame('', (string) $fight->getBattleRound()->action, 'ответ игроку содержит текст сразу');
    }

    public function test_deadlock_retries_the_round_without_duplicating_damage(): void
    {
        $id = $this->enter();
        $attempts = 0;
        DB::beforeExecuting(static function (string $query) use (&$attempts): void {
            if (str_starts_with($query, 'insert into "battle_round_hits"') && ++$attempts === 1) {
                throw new PDOException('Deadlock found when trying to get lock; try restarting transaction', 40001);
            }
        });

        $result = app(FightOrchestrator::class)->attack($id, 1, 0);

        $this->assertSame(2, $attempts);
        $this->assertSame(1, (int) $result->getBattleRound()->round_number);
        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'hp_now' => 10]);
        $this->assertSame(10, (int) DB::table('battle_monster_damage')->sum('damage'));
        $this->assertDatabaseCount('battle_round_hits', 1);
    }

    public function test_stale_regeneration_does_not_restore_old_hp_or_resurrect_a_dead_spawn(): void
    {
        $this->freezeTime();
        $spawn = MonsterOnLocation::findOrFail(1);
        DB::table('monster_on_locations')->update(['hp_max' => 100, 'hp_now' => 20, 'last_regen_at' => now()->subSeconds(60)]);
        $spawn->regenerate();
        $this->assertSame(25, (int) $spawn->hp_now);
        DB::table('monster_on_locations')->update(['hp_now' => 0, 'active' => 0]);
        $spawn->regenerate();
        $this->assertSame(0, (int) $spawn->hp_now);
    }

    public function test_regeneration_preserves_pending_dot_damage_inside_combat(): void
    {
        $spawn = MonsterOnLocation::findOrFail(1);
        DB::table('monsters')->update(['does_not_regenerate_hp' => true]);
        $spawn->hp_now = 12;
        $spawn->regenerate();
        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'hp_now' => 12]);
    }

    public function test_solo_survival_reward_is_claimed_once_even_with_stale_session(): void
    {
        $this->seedDungeonReward();
        $session = DungeonSession::findOrFail(1);
        $location = Location::findOrFail(1);
        $coordinator = app(DungeonCoordinator::class);
        $coordinator->tryAdvanceSurvivalWave($session, $location);
        $coordinator->tryAdvanceSurvivalWave($session, $location);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 150, 'diamond' => 103]);
        $this->assertNotNull($session->fresh()->completed_at);
    }

    public function test_followers_use_the_primary_wave_counter_and_only_one_wave_is_spawned(): void
    {
        $this->seedDungeonReward(shared: true);
        DB::table('dungeons')->update(['wave_count' => 3]);
        DB::table('dungeon_sessions')->insert(['id' => 2, 'dungeon_id' => 1, 'user_id' => 2, 'primary_session_id' => 1, 'dungeon_run_id' => 1]);
        DB::table('dungeon_run_participants')->insert(['dungeon_run_id' => 1, 'user_id' => 2, 'dungeon_session_id' => 2]);
        DB::table('location_has_monsters')->insert(['location_id' => 1, 'monster_id' => 1]);
        $coordinator = app(DungeonCoordinator::class);
        $coordinator->tryAdvanceSurvivalWave(DungeonSession::findOrFail(2), Location::findOrFail(1));
        $coordinator->tryAdvanceSurvivalWave(DungeonSession::findOrFail(1), Location::findOrFail(1));
        $this->assertSame([2, 2], DB::table('dungeon_sessions')->orderBy('id')->pluck('current_wave')->map(fn ($value) => (int) $value)->all());
        $this->assertDatabaseCount('monster_on_locations', 1);
    }

    public function test_shared_survival_reward_and_completion_roll_back_when_delivery_fails(): void
    {
        $this->seedDungeonReward(shared: true);
        DB::statement("CREATE TRIGGER fail_reward BEFORE UPDATE OF diamond ON users BEGIN SELECT RAISE(ABORT, 'Delivery failed'); END");
        $this->expectException(QueryException::class);
        try {
            app(DungeonCoordinator::class)->tryAdvanceSurvivalWave(DungeonSession::findOrFail(1), Location::findOrFail(1));
        } finally {
            $this->assertDatabaseHas('dungeon_runs', ['id' => 1, 'status' => 'active']);
            $this->assertDatabaseHas('dungeon_sessions', ['id' => 1, 'completed_at' => null]);
            $this->assertDatabaseHas('users', ['id' => 1, 'money' => 100, 'diamond' => 100]);
        }
    }

    public function test_expiry_rechecks_session_and_closes_active_battle_before_teleport(): void
    {
        $id = $this->enter();
        $this->seedDungeonReward();
        DB::table('monster_on_locations')->insert(['id' => 1, 'monster_id' => 1, 'location_id' => 1, 'dungeon_session_id' => 1]);
        DB::table('dungeon_sessions')->update(['expires_at' => now()->subSecond()]);
        $coordinator = app(DungeonCoordinator::class);
        $this->assertTrue($coordinator->expireSessionIfNeeded($this->economyUser()));
        $this->assertFalse($coordinator->expireSessionIfNeeded($this->economyUser()));
        $this->assertDatabaseHas('users', ['id' => 1, 'location_id' => 2]);
        $this->assertDatabaseHas('battles', ['id' => $id, 'status' => 0]);
        $this->assertDatabaseCount('dungeon_sessions', 0);
    }

    public function test_ending_a_dungeon_run_keeps_spawns_used_by_battle_logs(): void
    {
        $id = $this->enter();
        $this->seedDungeonReward();
        DB::table('monster_on_locations')->insert(['id' => 1, 'monster_id' => 1, 'location_id' => 1, 'dungeon_session_id' => 1]);
        DB::table('monster_on_locations')->insert(['id' => 2, 'monster_id' => 1, 'location_id' => 1, 'dungeon_session_id' => 1]);
        DB::table('dungeon_sessions')->update(['expires_at' => now()->subSecond()]);

        $this->assertTrue(app(DungeonCoordinator::class)->expireSessionIfNeeded($this->economyUser()));

        $this->assertDatabaseHas('monster_on_locations', ['id' => 1, 'active' => 0, 'dungeon_session_id' => null]);
        $this->assertDatabaseMissing('monster_on_locations', ['id' => 2]);
        $this->assertDatabaseHas('battle_details', ['battle_id' => $id, 'location_monster_id' => 1]);
    }

    public function test_expiry_does_not_close_unrelated_battle_or_teleport_a_former_participant(): void
    {
        $this->seedDungeonReward(shared: true);
        DB::table('locations')->insert(['id' => 3]);
        DB::table('users')->where('id', 2)->update(['location_id' => 3]);
        DB::table('dungeon_run_participants')->insert(['dungeon_run_id' => 1, 'user_id' => 2, 'dungeon_session_id' => 99]);
        DB::table('battles')->insert(['id' => 99, 'location_id' => 3]);
        DB::table('battle_details')->insert(['battle_id' => 99, 'user_id' => 2]);
        DB::table('dungeon_sessions')->update(['expires_at' => now()->subSecond()]);
        $this->assertTrue(app(DungeonCoordinator::class)->expireSessionIfNeeded($this->economyUser()));
        $this->assertDatabaseHas('users', ['id' => 2, 'location_id' => 3]);
        $this->assertDatabaseHas('battles', ['id' => 99, 'status' => 1]);
    }
}
