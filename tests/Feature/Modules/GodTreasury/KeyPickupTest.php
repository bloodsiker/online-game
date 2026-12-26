<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\Item\Application\Services\ItemService;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class KeyPickupTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
        $this->sessionId = (int) DB::table('dungeon_sessions')->insertGetId(['dungeon_id' => 9, 'user_id' => 1, 'expires_at' => now()->addMinutes(15)]);
        DB::table('users')->where('id', 1)->update(['location_id' => 101]);
    }

    public function test_first_key_is_picked_up_second_stays_on_the_ground(): void
    {
        $first = $this->dropOnGround(61);
        $second = $this->dropOnGround(62);

        $this->assertSame('Вы подняли предмет "Костяной ключ"', $this->pickUp($first));
        $this->assertSame(1, $this->backpackCount(61));

        $this->assertSame('У вас уже есть ключ. Сначала примените его.', $this->pickUp($second));
        $this->assertSame(0, $this->backpackCount(62));
        $this->assertDatabaseHas('item_on_locations', ['item_id' => $second]);
    }

    public function test_other_items_are_picked_up_while_holding_a_key(): void
    {
        $this->giveItem(61);
        $spark = $this->dropOnGround(50);

        $this->assertSame('Вы подняли предмет "Искра"', $this->pickUp($spark));
        $this->assertSame(1, $this->backpackCount(50));
    }

    private function dropOnGround(int $shareItemId): int
    {
        $itemId = (int) DB::table('items')->insertGetId(['share_item_id' => $shareItemId]);
        DB::table('item_on_locations')->insert([
            'item_id' => $itemId, 'location_id' => 101, 'dungeon_session_id' => $this->sessionId,
            'loot_owner_id' => 1, 'count' => 1, 'interaction_type' => 'pickup',
        ]);

        return $itemId;
    }

    private function pickUp(int $itemId): string
    {
        return app(ItemService::class)->pickUpFromLocation($this->treasuryUser(), $itemId);
    }
}
