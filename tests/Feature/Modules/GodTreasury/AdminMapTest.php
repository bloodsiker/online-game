<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\GodTreasury\Application\UseCases\Admin\SaveTreasuryMap;
use App\Modules\GodTreasury\Application\UseCases\Admin\SaveTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class AdminMapTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
        // Вторая карта: подземелье 11, клетки 201–216 (4×4).
        DB::table('dungeons')->insert(['id' => 11, 'name' => json_encode(['ru' => 'Карта 4×4']), 'type' => 'linear', 'return_location_id' => 6]);
        DB::table('locations')->insert(array_map(fn (int $id): array => ['id' => $id, 'dungeon_id' => 11], range(201, 216)));
    }

    public function test_new_map_is_saved_with_its_seals(): void
    {
        $map = app(SaveTreasuryMap::class)->execute(null, $this->data());

        $this->assertSame(11, (int) $map->dungeon_id);
        $this->assertSame(210, (int) $map->door_location_id);
        $slots = DB::table('god_treasury_mechanism_slots')->where('map_id', $map->id)->orderBy('id')->get();
        $this->assertSame([201, 204, 213, 216], $slots->pluck('location_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(['ru' => 'Печать 201', 'uk' => 'Печать 201'], json_decode($slots[0]->name, true));
    }

    public function test_editing_replaces_seals(): void
    {
        $map = app(SaveTreasuryMap::class)->execute(null, $this->data());
        $data = $this->data();
        $data['seals'][0]['location_id'] = 202;

        app(SaveTreasuryMap::class)->execute($map->fresh(), $data);

        $this->assertSame([202, 204, 213, 216], DB::table('god_treasury_mechanism_slots')->where('map_id', $map->id)
            ->orderBy('id')->pluck('location_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_cells_must_belong_to_the_dungeon(): void
    {
        $this->assertRejected(['door_location_id' => 105], 'door_location_id');
        $this->assertRejected(['start_location_id' => 105], 'start_location_id');
        $this->assertRejected(['seals' => $this->seals([201, 204, 213, 105])], 'seals');
    }

    public function test_seals_are_on_distinct_cells_and_not_on_the_door(): void
    {
        $this->assertRejected(['seals' => $this->seals([201, 201, 213, 216])], 'seals');
        $this->assertRejected(['seals' => $this->seals([201, 204, 213, 210])], 'seals');
        $this->assertRejected(['seals' => $this->seals([201, 204, 213])], 'seals');
    }

    public function test_dungeon_can_hold_only_one_map_and_not_the_hall(): void
    {
        $this->assertRejected(['dungeon_id' => 9, 'door_location_id' => 105, 'seals' => $this->seals([101, 103, 107, 109])], 'dungeon_id');
        $this->assertRejected(['dungeon_id' => 10, 'door_location_id' => 110, 'seals' => $this->seals([110, 110, 110, 110])], 'dungeon_id');
    }

    public function test_map_with_active_run_cannot_be_edited(): void
    {
        $this->startRun();

        try {
            app(SaveTreasuryMap::class)->execute(GodTreasuryMap::query()->findOrFail(1), [
                'tier_id' => 1, 'dungeon_id' => 9, 'door_location_id' => 105, 'start_location_id' => null, 'is_active' => false,
                'seals' => $this->seals([102, 106, 108, 104]),
            ]);
            $this->fail('правка должна быть запрещена');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('map', $exception->errors());
        }
    }

    public function test_hall_must_live_outside_map_dungeons(): void
    {
        try {
            app(SaveTreasurySettings::class)->execute(
                ['hall_location_id' => 101, 'spark_share_item_id' => 50, 'extension_seconds' => 30, 'extension_chance_percent' => 20],
                [],
            );
            $this->fail('зал в подземелье карты должен быть запрещён');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('hall_location_id', $exception->errors());
        }

        app(SaveTreasurySettings::class)->execute(
            ['hall_location_id' => 110, 'spark_share_item_id' => 50, 'extension_seconds' => 45, 'extension_chance_percent' => 10],
            [1 => ['spark_cost' => 7, 'keys_phase_seconds' => 1200, 'hall_seconds' => 150, 'chest_count' => 9]],
        );
        $this->assertSame(45, (int) DB::table('god_treasury_settings')->value('extension_seconds'));
        $this->assertSame(1200, (int) DB::table('god_treasury_tiers')->where('id', 1)->value('keys_phase_seconds'));

        try {
            app(SaveTreasurySettings::class)->execute(
                ['hall_location_id' => 110, 'spark_share_item_id' => 50, 'extension_seconds' => 30, 'extension_chance_percent' => 20],
                [1 => ['spark_cost' => 5, 'keys_phase_seconds' => 900, 'hall_seconds' => 120, 'chest_count' => 8, 'hall_location_id' => 103]],
            );
            $this->fail('зал редкости в подземелье карты должен быть запрещён');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tiers.1.hall_location_id', $exception->errors());
        }
    }

    /** @param  array<string, mixed>  $override */
    private function assertRejected(array $override, string $field): void
    {
        try {
            app(SaveTreasuryMap::class)->execute(null, array_merge($this->data(), $override));
            $this->fail("ожидалась ошибка в поле {$field}");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    /** @return array{tier_id: int, dungeon_id: int, door_location_id: int, start_location_id: ?int, is_active: bool, seals: list<array{location_id: int, name_ru: string, name_uk: string}>} */
    private function data(): array
    {
        return ['tier_id' => 1, 'dungeon_id' => 11, 'door_location_id' => 210, 'start_location_id' => null, 'is_active' => true, 'seals' => $this->seals([201, 204, 213, 216])];
    }

    /**
     * @param  list<int>  $cells
     * @return list<array{location_id: int, name_ru: string, name_uk: string}>
     */
    private function seals(array $cells): array
    {
        return array_map(fn (int $cell): array => ['location_id' => $cell, 'name_ru' => 'Печать '.$cell, 'name_uk' => ''], $cells);
    }
}
