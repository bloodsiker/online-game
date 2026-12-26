<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Quest;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Application\Services\PartyBossQuestCredit;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Application\UseCases\AutoCompleteClanQuest;
use App\Modules\Quest\Application\UseCases\CompleteQuest;
use App\Modules\Quest\Domain\Events\QuestItemDropped;
use App\Modules\Quest\Application\Services\QuestDefinitionsCache;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class QuestKillProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        Schema::create('player_active_effects', function (Blueprint $table): void {
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('effect_id')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
        $this->createTables();
        QuestDefinitionsCache::flush();
    }

    public function test_finished_clan_quest_is_completed_automatically(): void
    {
        [$user, $progress] = $this->clanQuestAt(required: 5, amount: 5);
        $complete = Mockery::mock(CompleteQuest::class);
        $complete->shouldReceive('execute')->once()
            ->withArgs(fn ($u, $q, $id, $rev): bool => $u->id === $user->id && $id === (int) $progress->id && $rev === (int) $progress->revision);

        $title = (new AutoCompleteClanQuest($complete))->execute($user);

        $this->assertNotNull($title);
    }

    public function test_unfinished_clan_quest_is_left_for_manual_turn_in(): void
    {
        [$user] = $this->clanQuestAt(required: 5, amount: 4);
        $complete = Mockery::mock(CompleteQuest::class);
        $complete->shouldNotReceive('execute');

        $this->assertNull((new AutoCompleteClanQuest($complete))->execute($user));
    }

    public function test_auto_complete_failure_does_not_break_the_caller(): void
    {
        [$user] = $this->clanQuestAt(required: 5, amount: 5);
        $complete = Mockery::mock(CompleteQuest::class);
        $complete->shouldReceive('execute')->once()->andThrow(new \RuntimeException('boom'));

        $this->assertNull((new AutoCompleteClanQuest($complete))->execute($user));
    }

    public function test_party_boss_kill_credits_only_contributing_quest_holders_once_per_clan(): void
    {
        [$first, $firstQuest] = $this->clanQuestAt(required: 2, amount: 0);
        $killer = User::query()->create(['name' => 'Killer']);
        $holders = ['Same clan' => 1, 'Other clan' => 2, 'No damage' => 3];
        $progressByClan = [];
        foreach ($holders as $name => $clanId) {
            $user = User::query()->create(['name' => $name]);
            DB::table('clan_members')->insert(['user_id' => $user->id, 'clan_id' => $clanId]);
            $quest = Quest::query()->create(['title' => $name, 'type' => 'clan']);
            $objective = QuestObjective::query()->create(['quest_id' => $quest->id, 'type' => 'kill', 'target_id' => 7, 'required_amount' => 2]);
            $progress = QuestClanProgress::query()->create([
                'quest_id' => $quest->id, 'clan_id' => $clanId, 'user_id' => $user->id, 'status' => 'in_progress',
            ]);
            QuestClanObjective::query()->create(['quest_clan_progress_id' => $progress->id, 'quest_objective_id' => $objective->id]);
            $progressByClan[$clanId] = $progress;
        }

        Schema::create('parties', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
        });
        Schema::create('party_members', function (Blueprint $table): void {
            $table->unsignedBigInteger('party_id');
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('battle_monster_damage', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('battle_id');
            $table->unsignedBigInteger('location_monster_id');
            $table->unsignedBigInteger('user_id');
            $table->integer('damage');
        });
        DB::table('parties')->insert(['id' => 1, 'status' => 'open']);
        foreach (DB::table('users')->get() as $user) {
            DB::table('party_members')->insert(['party_id' => 1, 'user_id' => $user->id]);
            DB::table('battle_monster_damage')->insert([
                'battle_id' => 20,
                'location_monster_id' => $user->name === 'No damage' ? 12 : 11,
                'user_id' => $user->id,
                'damage' => 10,
            ]);
        }

        $boss = $this->monsterSpawn(7);
        $boss->id = 11;
        $autoComplete = $this->mock(AutoCompleteClanQuest::class);
        $autoComplete->shouldReceive('execute')->once()->withArgs(fn (User $user): bool => $user->id === $first->id);
        $autoComplete->shouldReceive('execute')->once()->withArgs(fn (User $user): bool => $user->id === $progressByClan[2]->user_id);
        DB::transaction(fn () => app(PartyBossQuestCredit::class)->award($killer, $boss, 20));

        $this->assertEquals(1, $firstQuest->objectives()->value('amount'));
        $this->assertEquals(0, $progressByClan[1]->objectives()->value('amount'));
        $this->assertEquals(1, $progressByClan[2]->objectives()->value('amount'));
        $this->assertEquals(0, $progressByClan[3]->objectives()->value('amount'));
    }

    /** @return array{0: User, 1: QuestClanProgress} */
    private function clanQuestAt(int $required, int $amount): array
    {
        $user = User::query()->create(['name' => 'leader']);
        DB::table('monsters')->insert(['id' => 7, 'name' => 'Мышь']);
        DB::table('clans')->insert(['id' => 1, 'name' => 'Клан', 'owner_id' => $user->id]);
        DB::table('clan_members')->insert(['id' => 1, 'user_id' => $user->id, 'clan_id' => 1]);
        $quest = Quest::query()->create(['title' => 'Мышиная напасть', 'type' => 'clan']);
        $objective = QuestObjective::query()->create(['quest_id' => $quest->id, 'type' => 'kill', 'target_id' => 7, 'required_amount' => $required]);
        $progress = QuestClanProgress::query()->create(['quest_id' => $quest->id, 'clan_id' => 1, 'user_id' => $user->id, 'status' => 'in_progress']);
        QuestClanObjective::query()->create(['quest_clan_progress_id' => $progress->id, 'quest_objective_id' => $objective->id, 'amount' => $amount]);

        return [$user, $progress->fresh()];
    }

    public function test_clan_kill_objective_increments_and_returns_message(): void
    {
        $user = User::query()->create(['name' => 'leader']);
        DB::table('monsters')->insert(['id' => 7, 'name' => 'Мышь']);
        DB::table('clans')->insert(['id' => 1, 'name' => 'Клан', 'owner_id' => $user->id]);
        DB::table('clan_members')->insert(['id' => 1, 'user_id' => $user->id, 'clan_id' => 1]);

        $quest = Quest::query()->create(['title' => 'Мышиная напасть', 'type' => 'clan']);
        $objective = QuestObjective::query()->create([
            'quest_id' => $quest->id,
            'type' => 'kill',
            'target_id' => 7,
            'required_amount' => 30,
        ]);

        $progress = QuestClanProgress::query()->create([
            'quest_id' => $quest->id,
            'clan_id' => 1,
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);
        $clanObjective = QuestClanObjective::query()->create([
            'quest_clan_progress_id' => $progress->id,
            'quest_objective_id' => $objective->id,
            'amount' => 12,
        ]);

        $spawn = new MonsterOnLocation;
        $spawn->monster_id = 7;
        $spawn->location_id = 1;
        $spawn->hp_max = 100;
        $spawn->hp_now = 100;
        $spawn->active = 1;

        $messages = app(QuestProgressService::class)
            ->progressKillAndCollect($this->playerOf($user), $spawn);

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('[Клан]', $messages[0]);
        $this->assertSame(13, $clanObjective->fresh()->amount);
    }

    public function test_kill_objective_for_other_monster_is_ignored(): void
    {
        $user = User::query()->create(['name' => 'leader2']);
        $quest = Quest::query()->create(['title' => 'Крысы', 'type' => 'main']);
        $objective = QuestObjective::query()->create([
            'quest_id' => $quest->id,
            'type' => 'kill',
            'target_id' => 99,
            'required_amount' => 5,
        ]);

        DB::table('players')->insert(['id' => $user->id, 'user_id' => $user->id, 'lvl' => 1]);
        DB::table('quest_players')->insert([
            'id' => 1,
            'player_id' => $user->id,
            'quest_id' => $quest->id,
            'status' => 'in_progress',
        ]);
        $playerObjectiveId = DB::table('quest_player_objectives')->insertGetId([
            'quest_player_id' => 1,
            'quest_objective_id' => $objective->id,
            'amount' => 0,
        ]);

        // Убили не ту цель — прогресс не должен измениться и сообщение не придёт
        $spawn = new MonsterOnLocation;
        $spawn->monster_id = 7;
        $spawn->location_id = 1;
        $spawn->hp_max = 10;
        $spawn->hp_now = 10;
        $spawn->active = 1;

        $player = Player::query()->findOrFail($user->id);
        $user->setRelation('player', $player);

        $messages = app(QuestProgressService::class)
            ->progressKillAndCollect($player, $spawn);

        $this->assertSame([], $messages);
        $this->assertSame(0, (int) DB::table('quest_player_objectives')->where('id', $playerObjectiveId)->value('amount'));
    }

    public function test_quest_item_notification_is_dispatched_for_an_active_accepted_collect_objective(): void
    {
        Event::fake([QuestItemDropped::class]);

        $user = User::query()->create(['name' => 'collector']);
        DB::table('players')->insert(['id' => $user->id, 'user_id' => $user->id, 'lvl' => 1]);
        DB::table('monsters')->insert(['id' => 7, 'name' => 'Хранитель']);
        DB::table('share_items')->insert(['id' => 42, 'name' => 'Треснувший амулет', 'type' => 'quest']);

        $quest = Quest::query()->create(['title' => 'Треснувшая реликвия', 'type' => 'main']);
        $objective = QuestObjective::query()->create([
            'quest_id' => $quest->id,
            'type' => 'collect',
            'target_id' => 7,
            'share_item_id' => 42,
            'required_amount' => 1,
            'drop_chance' => 100,
        ]);

        DB::table('quest_players')->insert([
            'id' => 1,
            'player_id' => $user->id,
            'quest_id' => $quest->id,
            'status' => 'in_progress',
        ]);
        DB::table('quest_player_objectives')->insert([
            'quest_player_id' => 1,
            'quest_objective_id' => $objective->id,
            'amount' => 0,
        ]);

        $backpackService = Mockery::mock(BackpackService::class);
        $backpackService->shouldReceive('addItemByShareItem')->once()->andReturn(new Backpack);

        $service = new QuestProgressService($backpackService);
        $service->progressKillAndCollect(
            Player::query()->findOrFail($user->id),
            $this->monsterSpawn(7),
        );

        Event::assertDispatched(
            QuestItemDropped::class,
            fn (QuestItemDropped $event): bool => $event->recipient->is($user) && $event->shareItemId === 42,
        );
    }

    public function test_quest_item_notification_is_not_dispatched_for_a_non_active_quest(): void
    {
        Event::fake([QuestItemDropped::class]);

        $user = User::query()->create(['name' => 'former-collector']);
        DB::table('players')->insert(['id' => $user->id, 'user_id' => $user->id, 'lvl' => 1]);
        DB::table('monsters')->insert(['id' => 7, 'name' => 'Хранитель']);
        DB::table('share_items')->insert(['id' => 42, 'name' => 'Треснувший амулет', 'type' => 'quest']);

        $quest = Quest::query()->create(['title' => 'Завершённый квест', 'type' => 'main']);
        $objective = QuestObjective::query()->create([
            'quest_id' => $quest->id,
            'type' => 'collect',
            'target_id' => 7,
            'share_item_id' => 42,
            'required_amount' => 1,
            'drop_chance' => 100,
        ]);

        DB::table('quest_players')->insert([
            'id' => 1,
            'player_id' => $user->id,
            'quest_id' => $quest->id,
            'status' => 'completed',
        ]);
        DB::table('quest_player_objectives')->insert([
            'quest_player_id' => 1,
            'quest_objective_id' => $objective->id,
            'amount' => 0,
        ]);

        $backpackService = Mockery::mock(BackpackService::class);
        $backpackService->shouldNotReceive('addItemByShareItem');

        $service = new QuestProgressService($backpackService);
        $service->progressKillAndCollect(
            Player::query()->findOrFail($user->id),
            $this->monsterSpawn(7),
        );

        Event::assertNotDispatched(QuestItemDropped::class);
    }

    public function test_use_item_objective_progresses_only_in_configured_location(): void
    {
        DB::table('locations')->insert(['id' => 1, 'name' => 'Алтарь', 'map_id' => 3]);
        $user = User::query()->create(['name' => 'ritualist', 'location_id' => 1]);
        DB::table('players')->insert(['id' => $user->id, 'user_id' => $user->id, 'lvl' => 1]);

        $quest = Quest::query()->create(['title' => 'Ритуал', 'type' => 'main']);
        $objective = QuestObjective::query()->create([
            'quest_id' => $quest->id,
            'type' => 'use_item',
            'target_type' => 'location',
            'target_id' => 1,
            'share_item_id' => 42,
            'consume_item' => false,
            'required_amount' => 2,
        ]);

        DB::table('quest_players')->insert([
            'id' => 1,
            'player_id' => $user->id,
            'quest_id' => $quest->id,
            'status' => 'in_progress',
        ]);
        DB::table('quest_player_objectives')->insert([
            'quest_player_id' => 1,
            'quest_objective_id' => $objective->id,
            'amount' => 0,
        ]);
        QuestDefinitionsCache::flush();

        $result = app(QuestProgressService::class)->progressItemUse(
            Player::query()->findOrFail($user->id),
            42,
        );

        $this->assertTrue($result['matched']);
        $this->assertFalse($result['consume']);
        $this->assertSame(1, (int) DB::table('quest_player_objectives')->value('amount'));
    }

    private function playerOf(User $user): Player
    {
        $player = new Player;
        $player->forceFill(['id' => $user->id, 'user_id' => $user->id]);
        $player->exists = true;
        $user->setRelation('player', $player);

        return $player;
    }

    private function monsterSpawn(int $monsterId): MonsterOnLocation
    {
        $spawn = new MonsterOnLocation;
        $spawn->monster_id = $monsterId;
        $spawn->location_id = 1;
        $spawn->hp_max = 10;
        $spawn->hp_now = 10;
        $spawn->active = 1;

        return $spawn;
    }

    private function createTables(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('clans');
        Schema::dropIfExists('clan_memberships');
        Schema::dropIfExists('quests');
        Schema::dropIfExists('quest_objectives');
        Schema::dropIfExists('quest_players');
        Schema::dropIfExists('quest_player_objectives');
        Schema::dropIfExists('quest_clan_progress');
        Schema::dropIfExists('quest_clan_objectives');
        Schema::dropIfExists('quest_stages');
        Schema::dropIfExists('monster_on_locations');
        Schema::dropIfExists('share_items');
        Schema::dropIfExists('npcs');

        Schema::create('locations', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->unsignedInteger('map_id')->nullable();
        });
        Schema::create('npcs', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->unsignedInteger('location_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('monsters', function (Blueprint $t): void {
            $t->string('element', 16)->nullable();
            $t->unsignedSmallInteger('element_power')->default(0);
            $t->json('element_resists')->nullable();
            $t->increments('id');
            $t->string('name')->nullable();
        });
        Schema::create('share_items', function (Blueprint $t): void {
            $t->string('element', 16)->nullable();
            $t->increments('id');
            $t->string('name');
            $t->string('type');
            $t->timestamps();
        });
        Schema::create('players', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('lvl')->default(1);
            $t->unsignedInteger('min_dmg')->default(1);
            $t->unsignedInteger('max_dmg')->default(2);
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('name');
            $t->boolean('is_admin')->default(0);
            $t->unsignedInteger('warehouse_count')->default(50);
            $t->unsignedInteger('bag_count')->default(25);
            $t->unsignedInteger('slot_count')->default(3);
            $t->unsignedInteger('location_id')->nullable();
            $t->timestamps();
        });
        Schema::create('clan_members', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('clan_id')->nullable();
        });
        Schema::create('clans', function (Blueprint $t): void {
            $t->unsignedSmallInteger('warehouse_level')->default(1);
            $t->increments('id');
            $t->string('name');
            $t->unsignedInteger('owner_id');
        });
        Schema::create('clan_memberships', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('clan_id');
        });
        Schema::create('quests', function (Blueprint $t): void {
            $t->increments('id');
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('type');
            $t->boolean('is_active')->default(1);
            $t->boolean('is_finish')->default(0);
            $t->timestamps();
        });
        Schema::create('quest_stages', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('quest_id');
            $t->unsignedInteger('order')->default(0);
        });
        Schema::create('quest_objectives', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('quest_id');
            $t->string('type');
            $t->string('target_type')->default('monster');
            $t->unsignedInteger('target_id')->nullable();
            $t->unsignedInteger('stage_id')->nullable();
            $t->unsignedInteger('required_amount');
            $t->unsignedInteger('share_item_id')->nullable();
            $t->boolean('consume_item')->default(true);
            $t->unsignedInteger('map_id')->nullable();
            $t->unsignedTinyInteger('drop_chance')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });
        Schema::create('quest_players', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('player_id');
            $t->unsignedInteger('quest_id');
            $t->string('status');
            $t->unsignedInteger('current_stage_id')->nullable();
            $t->timestamps();
        });
        Schema::create('quest_player_objectives', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('quest_player_id');
            $t->unsignedInteger('quest_objective_id');
            $t->unsignedInteger('amount')->default(0);
            $t->timestamps();
        });
        Schema::create('quest_clan_progress', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('quest_id');
            $t->unsignedInteger('clan_id');
            $t->unsignedInteger('user_id');
            $t->string('status');
            $t->unsignedInteger('current_stage_id')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('reset_at')->nullable();
            $t->timestamps();
        });
        Schema::create('quest_clan_objectives', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('quest_clan_progress_id');
            $t->unsignedInteger('quest_objective_id');
            $t->unsignedInteger('amount')->default(0);
            $t->timestamps();
        });
        Schema::create('monster_on_locations', function (Blueprint $t): void {
            $t->increments('id');
            $t->unsignedInteger('monster_id');
            $t->unsignedInteger('location_id');
            $t->unsignedInteger('hp_max')->default(1);
            $t->unsignedInteger('hp_now')->default(1);
            $t->boolean('active')->default(1);
            $t->timestamps();
        });
    }
}
