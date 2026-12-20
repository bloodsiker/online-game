<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Dungeon;

use App\Modules\Dungeon\Application\Services\DungeonCoordinator;
use App\Modules\Dungeon\Application\UseCases\ProcessExpiredDungeonRuns;
use App\Modules\Dungeon\Domain\Events\DungeonSessionClosed;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesBattleFixture;
use Tests\TestCase;

class DungeonSessionReturnLocationTest extends TestCase
{
    use CreatesBattleFixture;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBattleTables();
        Schema::table('dungeon_sessions', fn (Blueprint $table) => $table->unsignedBigInteger('return_location_id')->nullable());
        Schema::table('dungeons', fn (Blueprint $table) => $table->boolean('is_endless')->default(false));
        $this->seedBattleFixture();
        Event::fake([DungeonSessionClosed::class, UserLocationChanged::class]);
        DB::table('monster_on_locations')->delete();
        DB::table('locations')->insert([['id' => 6, 'dungeon_id' => null], ['id' => 77, 'dungeon_id' => null], ['id' => 50, 'dungeon_id' => 1]]);
        DB::table('dungeons')->insert(['id' => 1, 'name' => json_encode(['ru' => 'Карта']), 'type' => 'linear', 'return_location_id' => 6]);
    }

    public function test_exit_returns_to_session_return_location_and_dispatches_event(): void
    {
        [$user, $sessionId] = $this->soloSession(returnLocationId: 77);

        app(DungeonCoordinator::class)->exitDungeon($user);

        $this->assertSame(77, (int) $user->fresh()->location_id);
        $this->assertDatabaseMissing('dungeon_sessions', ['id' => $sessionId]);
        Event::assertDispatched(DungeonSessionClosed::class, fn (DungeonSessionClosed $e): bool => $e->sessionId === $sessionId && $e->userId === 1 && $e->dungeonId === 1);
    }

    public function test_expired_solo_session_returns_to_session_return_location(): void
    {
        [$user] = $this->soloSession(returnLocationId: 77, expiresAt: now()->subSecond());

        $this->assertTrue(app(DungeonCoordinator::class)->expireSessionIfNeeded($user));

        $this->assertSame(77, (int) $user->fresh()->location_id);
        Event::assertDispatched(DungeonSessionClosed::class);
    }

    public function test_without_session_return_location_falls_back_to_dungeon(): void
    {
        [$user] = $this->soloSession(returnLocationId: null);

        app(DungeonCoordinator::class)->exitDungeon($user);

        $this->assertSame(6, (int) $user->fresh()->location_id);
    }

    public function test_scheduler_expires_solo_session_without_run(): void
    {
        [, $sessionId] = $this->soloSession(returnLocationId: 77, expiresAt: now()->subSecond());

        $this->assertSame(1, app(ProcessExpiredDungeonRuns::class)->execute(now()));

        $this->assertDatabaseMissing('dungeon_sessions', ['id' => $sessionId]);
        $this->assertDatabaseHas('users', ['id' => 1, 'location_id' => 77]);
    }

    public function test_scheduler_skips_solo_session_that_has_not_expired(): void
    {
        $this->soloSession(returnLocationId: 77, expiresAt: now()->addMinute());

        $this->assertSame(0, app(ProcessExpiredDungeonRuns::class)->execute(now()));
        $this->assertDatabaseCount('dungeon_sessions', 1);
    }

    /** @return array{0: User, 1: int} */
    private function soloSession(?int $returnLocationId, mixed $expiresAt = null): array
    {
        DB::table('users')->where('id', 1)->update(['location_id' => 50]);
        $id = (int) DB::table('dungeon_sessions')->insertGetId([
            'dungeon_id' => 1, 'user_id' => 1, 'return_location_id' => $returnLocationId, 'expires_at' => $expiresAt,
        ]);

        return [$this->economyUser(), $id];
    }
}
