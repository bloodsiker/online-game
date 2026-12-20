<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\GodTreasury\Application\UseCases\OpenHallChest;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class HallChestTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    private int $runId;

    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
        $this->freezeSecond();
        $this->runId = $this->startRun(phase: 'hall', secondsLeft: 120, openedSlots: [1, 2, 3, 4], locationId: 111);
        $this->sessionId = (int) DB::table('god_treasury_runs')->where('id', $this->runId)->value('dungeon_session_id');
    }

    public function test_chest_on_this_cell_opens_at_once_and_loot_goes_to_backpack(): void
    {
        $chest = $this->hideChest(111);

        $result = $this->open($chest);

        $this->assertSame('Сундук открыт.', $result['message']);
        $this->assertSame(0, $result['extended_by']);
        $this->assertSame(2, $this->backpackCount(50));
        $this->assertDatabaseMissing('items', ['id' => $chest]);
        $this->assertDatabaseMissing('item_on_locations', ['item_id' => $chest]);
        $this->assertDatabaseCount('god_treasury_chests', 0);
        $this->assertUnavailable($chest, 'Сундука здесь нет.');
    }

    public function test_chest_on_another_cell_must_be_found_first(): void
    {
        $chest = $this->hideChest(112);

        $this->assertUnavailable($chest, 'Сундука здесь нет.');
        $this->assertDatabaseHas('item_on_locations', ['item_id' => $chest, 'location_id' => 112]);
    }

    public function test_extension_adds_time_to_hall_and_session(): void
    {
        DB::table('god_treasury_settings')->update(['extension_chance_percent' => 100]);
        $endsBefore = now()->addSeconds(120);

        $result = $this->open($this->hideChest(111));

        $this->assertSame(30, $result['extended_by']);
        $this->assertSame('Сундук открыт. Время продлено на 30 сек.', $result['message']);
        $this->assertSame($endsBefore->copy()->addSeconds(30)->timestamp, $result['ends_at']);
        $this->assertSame($endsBefore->copy()->addSeconds(30)->toDateTimeString(), (string) DB::table('dungeon_sessions')->where('id', $this->sessionId)->value('expires_at'));
    }

    public function test_after_hall_time_chests_are_closed(): void
    {
        $chest = $this->hideChest(111);
        $this->travel(121)->seconds();

        $this->assertUnavailable($chest, 'Время в сокровищнице истекло.');
    }

    public function test_other_players_chest_is_unavailable(): void
    {
        DB::table('dungeon_sessions')->insert(['id' => 50, 'dungeon_id' => 10, 'user_id' => 2]);
        $otherRun = (int) DB::table('god_treasury_runs')->insertGetId([
            'user_id' => 2, 'dungeon_session_id' => 50, 'tier_id' => 1, 'phase' => 'hall', 'phase_ends_at' => now()->addMinute(),
        ]);

        $this->assertUnavailable($this->hideChest(111, $otherRun, 50), 'Сундука здесь нет.');
    }

    public function test_treasury_chest_is_recognised(): void
    {
        $this->assertTrue(OpenHallChest::isTreasuryChest($this->hideChest(111)));
        $this->assertFalse(OpenHallChest::isTreasuryChest((int) DB::table('items')->insertGetId(['share_item_id' => 53])));
    }

    private function hideChest(int $locationId, ?int $runId = null, ?int $sessionId = null): int
    {
        $itemId = (int) DB::table('items')->insertGetId(['share_item_id' => 53]);
        DB::table('god_treasury_chests')->insert(['run_id' => $runId ?? $this->runId, 'item_id' => $itemId]);
        DB::table('item_on_locations')->insert([
            'item_id' => $itemId, 'location_id' => $locationId, 'count' => 1, 'interaction_type' => 'open_here',
            'loot_owner_id' => $runId === null ? 1 : 2, 'dungeon_session_id' => $sessionId ?? $this->sessionId,
        ]);

        return $itemId;
    }

    /** @return array{message: string, loot: list<array<string, mixed>>, extended_by: int, ends_at: int} */
    private function open(int $itemId): array
    {
        return app(OpenHallChest::class)->execute($this->treasuryUser(), $itemId);
    }

    private function assertUnavailable(int $itemId, string $message): void
    {
        try {
            $this->open($itemId);
            $this->fail('сундук не должен открыться');
        } catch (ChestUnavailableException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }
    }
}
