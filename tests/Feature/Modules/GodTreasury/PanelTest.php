<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\GodTreasury\Application\Services\GodTreasuryPanel;
use App\Modules\GodTreasury\Presentation\ViewData\GodTreasuryPanelProps;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_key_phase_state_on_a_seal_cell(): void
    {
        $this->startRun(openedSlots: [2], locationId: 102);
        $this->giveItem(62);

        $state = app(GodTreasuryPanel::class)->forUser($this->treasuryUser())->toArray();

        $this->assertSame('keys', $state['phase']);
        $this->assertSame('Золотой ключ', $state['heldKeyName']);
        $this->assertSame(['name' => 'Печать 1', 'opened' => false], $state['sealHere']);
        $this->assertFalse($state['onDoor']);
        $this->assertFalse($state['doorOpen']);
        $this->assertSame([false, true, false, false], array_column($state['mechanisms'], 'opened'));
    }

    public function test_hall_state_counts_chests_on_this_cell(): void
    {
        $runId = $this->startRun(phase: 'hall', openedSlots: [1, 2, 3, 4], locationId: 111);
        $sessionId = (int) DB::table('god_treasury_runs')->where('id', $runId)->value('dungeon_session_id');
        foreach ([111, 111, 112] as $location) {
            $item = (int) DB::table('items')->insertGetId(['share_item_id' => 53]);
            DB::table('god_treasury_chests')->insert(['run_id' => $runId, 'item_id' => $item]);
            DB::table('item_on_locations')->insert(['item_id' => $item, 'location_id' => $location, 'count' => 1,
                'interaction_type' => 'open_here', 'loot_owner_id' => 1, 'dungeon_session_id' => $sessionId]);
        }

        $state = app(GodTreasuryPanel::class)->forUser($this->treasuryUser())->toArray();

        $this->assertSame(['hall', 3, 8, 2], [$state['phase'], $state['chestsLeft'], $state['chestsTotal'], $state['chestsHere']]);
    }

    public function test_props_carry_urls_and_translated_labels(): void
    {
        $this->startRun(locationId: 105);

        $props = GodTreasuryPanelProps::make(app(GodTreasuryPanel::class)->forUser($this->treasuryUser()));

        $this->assertTrue($props['panel']['onDoor']);
        $this->assertSame(route('god-treasury.state'), $props['urls']['state']);
        $this->assertSame(route('god-treasury.mechanism'), $props['urls']['mechanism']);
        $this->assertSame('Покинуть сокровищницу', $props['labels']['exit']);
        $this->assertStringContainsString(':count', $props['labels']['chestsHere']);
    }

    public function test_state_endpoint_returns_null_without_run(): void
    {
        $this->withoutMiddleware()->actingAs($this->treasuryUser())
            ->getJson(route('god-treasury.state'))
            ->assertOk()
            ->assertExactJson(['panel' => null]);
    }
}
