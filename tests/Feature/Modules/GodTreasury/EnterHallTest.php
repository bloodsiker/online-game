<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\GodTreasury\Application\UseCases\EnterHall;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class EnterHallTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_door_is_locked_until_all_seals_are_open(): void
    {
        $this->startRun(openedSlots: [1, 2, 3], locationId: 105);

        $this->assertSame('Дверь заперта: откройте все четыре печати.', $this->enter());
        $this->assertSame(105, (int) $this->treasuryUser()->location_id);
    }

    public function test_door_is_on_the_map_door_cell(): void
    {
        $this->startRun(openedSlots: [1, 2, 3, 4], locationId: 101);

        $this->assertSame('Здесь нет двери в зал.', $this->enter());
    }

    public function test_entering_hall_starts_rune_timer_and_places_chests(): void
    {
        $this->freezeSecond();
        $runId = $this->startRun(openedSlots: [1, 2, 3, 4], locationId: 105);

        $this->assertSame('Вы вошли в Сокровищницу богов! Сундуки спрятаны по залу — ищите.', $this->enter());

        $this->assertSame(110, (int) $this->treasuryUser()->location_id);
        $run = DB::table('god_treasury_runs')->where('id', $runId)->first();
        $this->assertSame('hall', $run->phase);
        $endsAt = now()->addSeconds(120)->toDateTimeString();
        $this->assertSame($endsAt, (string) $run->phase_ends_at);
        $session = DB::table('dungeon_sessions')->where('id', $run->dungeon_session_id)->first();
        $this->assertSame($endsAt, (string) $session->expires_at);
        $this->assertSame(10, (int) $session->dungeon_id, 'сессия переезжает в подземелье общего зала');
        $chests = DB::table('god_treasury_chests')->join('items', 'items.id', '=', 'god_treasury_chests.item_id')->where('run_id', $runId)->get();
        $this->assertCount(8, $chests);
        $this->assertSame([53], $chests->pluck('share_item_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
        $spots = DB::table('item_on_locations')->whereIn('item_id', $chests->pluck('item_id'))->get();
        $this->assertCount(8, $spots, 'каждый сундук лежит на клетке зала');
        foreach ($spots as $spot) {
            $this->assertContains((int) $spot->location_id, [111, 112], 'не на входе');
            $this->assertSame('open_here', $spot->interaction_type);
            $this->assertSame(1, (int) $spot->loot_owner_id);
            $this->assertSame((int) $run->dungeon_session_id, (int) $spot->dungeon_session_id);
        }
    }

    public function test_tier_with_own_hall_goes_there(): void
    {
        DB::table('dungeons')->insert(['id' => 12, 'name' => json_encode(['ru' => 'Зал обычной руны']), 'type' => 'linear', 'return_location_id' => 6]);
        DB::table('locations')->insert([['id' => 120, 'dungeon_id' => 12], ['id' => 121, 'dungeon_id' => 12]]);
        DB::table('god_treasury_tiers')->where('id', 1)->update(['hall_location_id' => 120]);
        $runId = $this->startRun(openedSlots: [1, 2, 3, 4], locationId: 105);

        $this->enter();

        $this->assertSame(120, (int) $this->treasuryUser()->location_id);
        $run = DB::table('god_treasury_runs')->where('id', $runId)->first();
        $this->assertSame(12, (int) DB::table('dungeon_sessions')->where('id', $run->dungeon_session_id)->value('dungeon_id'));
        $chestItems = DB::table('god_treasury_chests')->where('run_id', $runId)->pluck('item_id');
        $this->assertSame([121], DB::table('item_on_locations')->whereIn('item_id', $chestItems)->pluck('location_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
    }

    public function test_second_entry_does_not_duplicate_chests(): void
    {
        $runId = $this->startRun(openedSlots: [1, 2, 3, 4], locationId: 105);
        $this->enter();
        DB::table('users')->where('id', 1)->update(['location_id' => 105]);

        $this->assertSame('Время поиска ключей истекло.', $this->enter());
        $this->assertSame(8, DB::table('god_treasury_chests')->where('run_id', $runId)->count());
    }

    private function enter(): string
    {
        return app(EnterHall::class)->execute($this->treasuryUser());
    }
}
