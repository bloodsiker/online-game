<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\Dungeon\Application\Services\DungeonCoordinator;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_exit_during_key_search_returns_player_and_removes_keys(): void
    {
        $runId = $this->startRun(locationId: 103);
        $sessionId = (int) DB::table('god_treasury_runs')->where('id', $runId)->value('dungeon_session_id');
        $held = $this->giveItem(61);
        $groundKey = (int) DB::table('items')->insertGetId(['share_item_id' => 62]);
        DB::table('item_on_locations')->insert(['item_id' => $groundKey, 'location_id' => 107, 'dungeon_session_id' => $sessionId, 'loot_owner_id' => 1]);

        app(DungeonCoordinator::class)->exitDungeon($this->treasuryUser());

        $this->assertSame(1, (int) $this->treasuryUser()->location_id);
        $this->assertSame(0, $this->backpackCount(61));
        $this->assertDatabaseMissing('items', ['id' => $held]);
        $this->assertDatabaseMissing('item_on_locations', ['item_id' => $groundKey]);
        $this->assertDatabaseMissing('items', ['id' => $groundKey]);
        $this->assertDatabaseCount('god_treasury_runs', 0);
        $this->assertDatabaseCount('god_treasury_run_mechanisms', 0);
        $this->assertDatabaseCount('dungeon_sessions', 0);
    }

    public function test_hall_expiry_removes_unopened_chests_and_keeps_loot(): void
    {
        $runId = $this->startRun(phase: 'hall', secondsLeft: 60, openedSlots: [1, 2, 3, 4], locationId: 110);
        $this->giveItem(50, 4);
        $chestItem = (int) DB::table('items')->insertGetId(['share_item_id' => 53]);
        DB::table('god_treasury_chests')->insert(['run_id' => $runId, 'item_id' => $chestItem]);
        DB::table('item_on_locations')->insert(['item_id' => $chestItem, 'location_id' => 111, 'count' => 1, 'interaction_type' => 'open_here',
            'loot_owner_id' => 1, 'dungeon_session_id' => DB::table('god_treasury_runs')->where('id', $runId)->value('dungeon_session_id')]);
        $this->travel(61)->seconds();

        $this->assertTrue(app(DungeonCoordinator::class)->expireSessionIfNeeded($this->treasuryUser()));

        $this->assertSame(1, (int) $this->treasuryUser()->location_id);
        $this->assertSame(4, $this->backpackCount(50));
        $this->assertDatabaseMissing('items', ['id' => $chestItem]);
        $this->assertDatabaseMissing('item_on_locations', ['item_id' => $chestItem]);
        $this->assertDatabaseCount('god_treasury_chests', 0);
        $this->assertDatabaseCount('god_treasury_runs', 0);
    }
}
