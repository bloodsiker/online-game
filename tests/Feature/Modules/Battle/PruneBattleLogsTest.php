<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Battle;

use App\Modules\Battle\Application\UseCases\PruneBattleLogs;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Monster\Application\UseCases\PruneDeadMonsterSpawns;
use App\Modules\Scheduler\Application\UseCases\PruneScheduledTaskRuns;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBattleFixture;
use Tests\TestCase;

class PruneBattleLogsTest extends TestCase
{
    use CreatesBattleFixture;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBattleTables();
        Schema::create('boss_defeat_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('battle_id');
        });
        Schema::create('boss_knowledge_reward_claims', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('battle_id');
            $table->unsignedBigInteger('monster_on_location_id')->nullable();
        });
        Schema::create('scheduled_task_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('task_key');
            $table->timestamp('started_at');
            $table->timestamps();
        });
    }

    private function battle(int $id, int $status, string $updatedAt): void
    {
        DB::table('battles')->insert(['id' => $id, 'location_id' => 1, 'status' => $status, 'created_at' => $updatedAt, 'updated_at' => $updatedAt]);
        DB::table('battle_rounds')->insert(['id' => $id, 'battle_id' => $id, 'round_number' => 1, 'action' => 'x']);
        DB::table('battle_round_hits')->insert(['battle_round_id' => $id, 'participant_type' => 'user', 'participant_id' => 1, 'hp_after' => 1, 'action' => 'hit']);
        DB::table('battle_details')->insert(['battle_id' => $id, 'user_id' => 1]);
        DB::table('battle_monster_damage')->insert(['battle_id' => $id, 'user_id' => 1, 'location_monster_id' => 1, 'damage' => 5]);
    }

    public function test_old_finished_battles_are_removed_with_all_their_data(): void
    {
        $old = now()->subDays(20)->toDateTimeString();
        $this->battle(1, 0, $old);                                   // старый завершённый — удаляем целиком
        $this->battle(2, 0, now()->subDays(3)->toDateTimeString());  // свежий — оставляем
        $this->battle(3, 1, $old);                                   // старый, но ещё идёт — оставляем

        $result = app(PruneBattleLogs::class)->execute(now(), 14);

        $this->assertSame(['battles' => 1, 'rounds' => 1, 'bossRounds' => 0], $result);
        $this->assertSame([2, 3], DB::table('battles')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all());
        foreach (['battle_rounds', 'battle_details', 'battle_monster_damage'] as $table) {
            $this->assertDatabaseMissing($table, ['battle_id' => 1]);
            $this->assertDatabaseHas($table, ['battle_id' => 2]);
            $this->assertDatabaseHas($table, ['battle_id' => 3]);
        }
        $this->assertDatabaseMissing('battle_round_hits', ['battle_round_id' => 1]);
        $this->assertDatabaseHas('battle_round_hits', ['battle_round_id' => 2]);
    }

    public function test_boss_battles_are_kept(): void
    {
        $old = now()->subDays(20)->toDateTimeString();
        $this->battle(1, 0, $old);   // убит босс (есть в логе побед)
        $this->battle(2, 0, $old);   // участвует монстр-босс
        $this->battle(3, 0, $old);   // обычный
        DB::table('boss_defeat_logs')->insert(['battle_id' => 1]);
        DB::table('monsters')->insert(['id' => 5, 'name' => 'Босс', 'is_boss' => true]);
        DB::table('monster_on_locations')->insert(['id' => 7, 'monster_id' => 5, 'location_id' => 1]);
        DB::table('battle_details')->insert(['battle_id' => 2, 'location_monster_id' => 7]);

        app(PruneBattleLogs::class)->execute(now(), 14);

        $this->assertDatabaseHas('battle_rounds', ['battle_id' => 1]);
        $this->assertDatabaseHas('battle_rounds', ['battle_id' => 2]);
        $this->assertDatabaseMissing('battle_rounds', ['battle_id' => 3]);
        $this->assertDatabaseHas('battles', ['id' => 1]);
        $this->assertDatabaseHas('battles', ['id' => 2]);
        $this->assertDatabaseMissing('battles', ['id' => 3]);
    }

    public function test_boss_battles_lose_only_rounds_after_their_own_retention(): void
    {
        $this->battle(1, 0, now()->subDays(70)->toDateTimeString());  // бой с боссом старше 60 дней — стираем текст
        $this->battle(2, 0, now()->subDays(30)->toDateTimeString());  // бой с боссом моложе 60 дней — не трогаем
        DB::table('boss_defeat_logs')->insert([['battle_id' => 1], ['battle_id' => 2]]);

        $result = app(PruneBattleLogs::class)->execute(now(), 14, bossRetentionDays: 60);

        $this->assertSame(['battles' => 0, 'rounds' => 0, 'bossRounds' => 1], $result);
        $this->assertDatabaseMissing('battle_rounds', ['battle_id' => 1]);
        $this->assertDatabaseMissing('battle_round_hits', ['battle_round_id' => 1]);
        foreach (['battles' => 'id', 'battle_details' => 'battle_id', 'battle_monster_damage' => 'battle_id', 'boss_defeat_logs' => 'battle_id'] as $table => $column) {
            $this->assertDatabaseHas($table, [$column => 1]);
        }
        $this->assertDatabaseHas('battle_rounds', ['battle_id' => 2]);
        $this->assertDatabaseHas('battle_round_hits', ['battle_round_id' => 2]);
    }

    public function test_only_unreferenced_dead_spawns_older_than_retention_are_removed(): void
    {
        $old = now()->subDays(20)->toDateTimeString();
        $spawn = fn (int $id, array $extra = []) => DB::table('monster_on_locations')->insert([
            'id' => $id, 'monster_id' => 1, 'location_id' => 1, 'active' => 0, 'created_at' => $old, 'updated_at' => $old, ...$extra,
        ]);
        $spawn(1);                                                          // мёртвый и старый — удаляем
        $spawn(2, ['active' => 1]);                                         // живой — оставляем
        $spawn(3, ['updated_at' => now()->subDay()->toDateTimeString()]);   // убит недавно — оставляем
        $spawn(4);                                                          // на него ссылается сохранённый бой
        $spawn(5, ['clan_boss_stage_state_id' => 9]);                       // клановый босс — оставляем
        $spawn(6);                                                          // награда за знания босса
        $this->battle(10, 1, now()->toDateTimeString());
        DB::table('battle_details')->insert(['battle_id' => 10, 'location_monster_id' => 4]);
        DB::table('boss_knowledge_reward_claims')->insert(['battle_id' => 10, 'monster_on_location_id' => 6]);
        DB::table('monster_active_effects')->insert(['location_monster_id' => 1]);

        $this->assertSame(1, app(PruneDeadMonsterSpawns::class)->execute(now(), 14));

        $this->assertSame([2, 3, 4, 5, 6], DB::table('monster_on_locations')->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertDatabaseMissing('monster_active_effects', ['location_monster_id' => 1]);
    }

    public function test_scheduler_history_older_than_retention_is_removed(): void
    {
        DB::table('scheduled_task_runs')->insert([
            ['task_key' => 'a', 'started_at' => now()->subDays(10)],
            ['task_key' => 'a', 'started_at' => now()->subDays(8)],
            ['task_key' => 'a', 'started_at' => now()->subDays(2)],
        ]);

        $this->assertSame(2, app(PruneScheduledTaskRuns::class)->execute(now(), 7));
        $this->assertDatabaseCount('scheduled_task_runs', 1);
    }

    public function test_full_action_is_rebuilt_from_hits_when_round_text_is_not_stored(): void
    {
        $this->battle(1, 0, now()->toDateTimeString());
        DB::table('battle_rounds')->where('id', 1)->update(['action' => '']);
        DB::table('battle_round_hits')->insert(['battle_round_id' => 1, 'participant_type' => 'monster', 'participant_id' => 2, 'hp_after' => 1, 'action' => '<p>удар монстра</p>']);
        DB::table('battle_round_hits')->where('participant_type', 'user')->update(['action' => '<p>удар игрока</p>']);

        $this->assertSame('<p>удар игрока</p><p>удар монстра</p>', BattleRound::findOrFail(1)->fullAction());

        DB::table('battle_rounds')->where('id', 1)->update(['action' => '<p>старый раунд</p>']);
        $this->assertSame('<p>старый раунд</p>', BattleRound::findOrFail(1)->fullAction(), 'старые раунды отдают свой текст');
    }
}
