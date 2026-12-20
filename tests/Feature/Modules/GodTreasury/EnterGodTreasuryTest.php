<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Application\UseCases\EnterGodTreasury;
use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class EnterGodTreasuryTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_entering_creates_private_session_spawns_keys_and_moves_player(): void
    {
        $this->freezeSecond();
        $rune = $this->giveItem(52);

        $run = $this->enter($rune);

        $session = DB::table('dungeon_sessions')->where('user_id', 1)->first();
        $this->assertNotNull($session);
        $this->assertNull($session->dungeon_run_id);
        $this->assertSame(9, (int) $session->dungeon_id);
        $this->assertSame(1, (int) $session->return_location_id);
        $this->assertSame(now()->addSeconds(900)->toDateTimeString(), (string) $session->expires_at);

        $this->assertSame(TreasuryPhase::Keys, $run->phase);
        $this->assertSame((int) $session->id, (int) $run->dungeon_session_id);

        $mechanisms = DB::table('god_treasury_run_mechanisms')->where('run_id', $run->id)->get();
        $this->assertCount(4, $mechanisms);
        $this->assertEqualsCanonicalizing([61, 62, 63, 64], $mechanisms->pluck('key_share_item_id')->map(fn ($id) => (int) $id)->all());

        $keys = DB::table('item_on_locations')->join('items', 'items.id', '=', 'item_on_locations.item_id')
            ->where('item_on_locations.dungeon_session_id', $session->id)->get();
        $this->assertCount(4, $keys);
        $this->assertEqualsCanonicalizing([61, 62, 63, 64], $keys->pluck('share_item_id')->map(fn ($id) => (int) $id)->all());
        foreach ($keys as $key) {
            $this->assertContains((int) $key->location_id, range(101, 109));
            $this->assertSame(1, (int) $key->loot_owner_id);
            $this->assertSame('pickup', $key->interaction_type);
            $this->assertNull($key->expires_at);
        }

        $user = $this->treasuryUser();
        $this->assertContains((int) $user->location_id, range(101, 109));
        $this->assertSame(1, (int) $user->prev_location_id);
        $this->assertSame(0, $this->backpackCount(52));
    }

    public function test_rune_opens_an_active_map_of_its_tier(): void
    {
        $this->addMap(mapId: 2, dungeonId: 11, locations: range(201, 216), active: true);
        $this->addMap(mapId: 3, dungeonId: 12, locations: range(301, 325), active: false);
        DB::table('god_treasury_maps')->where('id', 1)->update(['is_active' => false]);

        $run = $this->enter($this->giveItem(52));

        $this->assertSame(2, (int) $run->map_id);
        $session = DB::table('dungeon_sessions')->where('user_id', 1)->first();
        $this->assertSame(11, (int) $session->dungeon_id);
        $this->assertEqualsCanonicalizing([5, 6, 7, 8], DB::table('god_treasury_run_mechanisms')->where('run_id', $run->id)->pluck('slot_id')->map(fn ($id) => (int) $id)->all());
        foreach (DB::table('item_on_locations')->where('dungeon_session_id', $session->id)->pluck('location_id') as $locationId) {
            $this->assertContains((int) $locationId, range(201, 216));
        }
        $this->assertContains((int) $this->treasuryUser()->location_id, range(201, 216));
    }

    public function test_every_map_of_the_tier_can_be_chosen(): void
    {
        $this->addMap(mapId: 2, dungeonId: 11, locations: range(201, 216), active: true);
        $seen = [];
        for ($i = 0; $i < 40 && count($seen) < 2; $i++) {
            $seen[(int) $this->enter($this->giveItem(52))->map_id] = true;
            DB::table('dungeon_sessions')->delete();
            DB::table('god_treasury_runs')->delete();
        }

        ksort($seen);
        $this->assertSame([1, 2], array_keys($seen), 'за 40 входов должны выпасть обе карты');
    }

    public function test_player_starts_on_the_map_start_cell_and_no_key_lies_there(): void
    {
        DB::table('god_treasury_maps')->where('id', 1)->update(['start_location_id' => 107]);

        for ($i = 0; $i < 5; $i++) {
            $run = $this->enter($this->giveItem(52));
            $this->assertSame(107, (int) $this->treasuryUser()->location_id);
            $this->assertNotContains(107, DB::table('item_on_locations')->where('dungeon_session_id', $run->dungeon_session_id)
                ->pluck('location_id')->map(fn ($id) => (int) $id)->all());
            DB::table('item_on_locations')->delete();
            DB::table('dungeon_sessions')->delete();
            DB::table('god_treasury_runs')->delete();
        }
    }

    public function test_key_search_time_comes_from_the_tier(): void
    {
        $this->freezeSecond();
        DB::table('god_treasury_tiers')->where('id', 1)->update(['keys_phase_seconds' => 1080]);

        $run = $this->enter($this->giveItem(52));

        $this->assertSame(now()->addSeconds(1080)->toDateTimeString(), $run->phase_ends_at->toDateTimeString());
    }

    public function test_without_active_map_rune_is_kept(): void
    {
        DB::table('god_treasury_maps')->update(['is_active' => false]);

        $this->assertBlocked($this->giveItem(52), 'Сокровищница ещё не готова.');
    }

    public function test_cannot_enter_from_another_dungeon(): void
    {
        DB::table('dungeons')->insert(['id' => 1, 'name' => json_encode(['ru' => 'Другое'])]);
        DB::table('dungeon_sessions')->insert(['dungeon_id' => 1, 'user_id' => 1]);

        $this->assertBlocked($this->giveItem(52), 'Сначала покиньте подземелье.');
    }

    public function test_cannot_enter_during_battle(): void
    {
        DB::table('battles')->insert(['id' => 5, 'location_id' => 1, 'status' => 1]);
        DB::table('battle_details')->insert(['battle_id' => 5, 'user_id' => 1, 'status' => 1]);

        $this->assertBlocked($this->giveItem(52), 'Нельзя открыть руну во время боя.');
    }

    public function test_cannot_enter_from_prison(): void
    {
        $this->app->instance(DetentionService::class, Mockery::mock(DetentionService::class, fn ($mock) => $mock->shouldReceive('blockLeaving')->andReturn('Вы находитесь в Темнице.')));

        $this->assertBlocked($this->giveItem(52), 'Вы находитесь в Темнице.');
    }

    private function assertBlocked(int $rune, string $message): void
    {
        try {
            $this->enter($rune);
            $this->fail('вход должен быть запрещён');
        } catch (ItemUseBlockedException $exception) {
            $this->assertSame($message, $exception->getMessage());
        }
        $this->assertSame(1, $this->backpackCount(52));
        $this->assertDatabaseCount('god_treasury_runs', 0);
    }

    /** @param  list<int>  $locations  первые четыре клетки получают печати */
    private function addMap(int $mapId, int $dungeonId, array $locations, bool $active): void
    {
        DB::table('dungeons')->insert(['id' => $dungeonId, 'name' => json_encode(['ru' => 'Карта '.$mapId]), 'type' => 'linear', 'return_location_id' => 6]);
        DB::table('locations')->insert(array_map(fn (int $id): array => ['id' => $id, 'dungeon_id' => $dungeonId], $locations));
        DB::table('god_treasury_maps')->insert(['id' => $mapId, 'tier_id' => 1, 'dungeon_id' => $dungeonId, 'door_location_id' => $locations[4], 'is_active' => $active]);
        foreach (array_slice($locations, 0, 4) as $location) {
            DB::table('god_treasury_mechanism_slots')->insert(['map_id' => $mapId, 'location_id' => $location, 'name' => json_encode(['ru' => 'Печать'])]);
        }
    }

    private function enter(int $rune): GodTreasuryRun
    {
        $slot = Backpack::query()->with('item')->where('item_id', $rune)->firstOrFail();

        return app(EnterGodTreasury::class)->execute($this->treasuryUser(), Player::query()->findOrFail(1), $slot);
    }
}
