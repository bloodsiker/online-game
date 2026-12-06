<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Item;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\Services\ItemContainerService;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemContainerEntry;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Database\Seeders\MushroomBasketSeeder;
use Database\Seeders\ResourceContainersSeeder;
use Database\Seeders\TreasureMapCaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesInventoryFixture;
use Tests\TestCase;

final class ItemContainerTest extends TestCase
{
    use CreatesInventoryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        $this->createInventoryTables();
        Schema::table('share_items', function (Blueprint $table): void {
            $table->json('description')->nullable();
            $table->string('image')->nullable();
            $table->string('rarity')->default('common');
            $table->integer('expire')->nullable();
            $table->string('slot')->nullable();
            foreach (['is_weight', 'is_active', 'is_auction_sellable', 'is_clan_warehouse_allowed', 'is_warehouse_allowed', 'is_slot_usable', 'is_use'] as $flag) {
                $table->boolean($flag)->default(false);
            }
            $table->integer('break_crystal')->default(0);
        });
        Schema::table('backpacks', fn (Blueprint $table) => $table->integer('sort_order')->default(0));
        Schema::table('users', fn (Blueprint $table) => $table->unsignedInteger('bag_count')->default(1));
        Schema::create('player_equipments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
        });
        Schema::create('treasure_hunts', fn (Blueprint $table) => $table->unsignedBigInteger('map_item_id')->nullable());
        (require database_path('migrations/2026_01_13_204606_create_player_slots_table.php'))->up();
        (require database_path('migrations/2026_11_29_110000_add_item_containers.php'))->up();
        $this->seedInventoryFixture();
        DB::table('player_equipments')->insert(['player_id' => 1]);

        DB::table('share_items')->insert([
            'id' => 201, 'type' => 'container', 'name' => '{"ru":"Лукошко"}',
            'container_capacity' => 1, 'container_allowed_types' => '["resource"]',
        ]);
        DB::table('items')->insert(['id' => 201, 'share_item_id' => 201]);
        DB::table('backpacks')->insert(['user_id' => 1, 'item_id' => 201]);
    }

    public function test_partial_stack_moves_preserve_quantity_and_instance_attributes(): void
    {
        $expiration = now()->addDay()->toDateTimeString();
        DB::table('items')->where('id', 1)->update(['expires_at' => $expiration, 'count_use' => 7]);
        $service = app(ItemContainerService::class);

        $service->deposit($this->economyUser(), 201, 1, 4);
        $entry = ItemContainerEntry::query()->sole();
        $this->assertNotSame(1, $entry->item_id);
        $this->assertDatabaseHas('backpacks', ['item_id' => 1, 'count' => 6]);
        $this->assertDatabaseMissing('backpacks', ['item_id' => $entry->item_id]);

        $service->withdraw($this->economyUser(), 201, $entry->item_id, 2);
        $this->assertDatabaseHas('item_container_entries', ['id' => $entry->id, 'count' => 2]);
        $this->assertDatabaseHas('items', ['expires_at' => $expiration, 'count_use' => 7]);
        $this->assertEquals(8, DB::table('backpacks')->where('item_id', '!=', 201)->sum('count'));

        $service->withdraw($this->economyUser(), 201, $entry->item_id, 2);
        $this->assertDatabaseCount('item_container_entries', 0);
        $this->assertDatabaseHas('backpacks', ['item_id' => $entry->item_id, 'count' => 2]);
        $this->assertEquals(10, DB::table('backpacks')->where('item_id', '!=', 201)->sum('count'));
    }

    public function test_deposit_rejects_excess_quantity_and_nested_containers(): void
    {
        $this->withoutMiddleware()->actingAs($this->economyUser());

        $this->postJson(route('items.container.deposit', 201), ['item_id' => 1, 'quantity' => 11])->assertUnprocessable();
        $this->postJson(route('items.container.deposit', 201), ['item_id' => 201, 'quantity' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('item_container_entries', 0);
        $this->assertDatabaseHas('backpacks', ['item_id' => 1, 'count' => 10]);
    }

    public function test_full_and_foreign_containers_reject_mutations_and_stashed_items_cannot_be_reused(): void
    {
        $this->withoutMiddleware()->actingAs($this->economyUser());
        $deposit = route('items.container.deposit', 201);
        DB::table('share_items')->insert(['id' => 2, 'name' => '{"ru":"Яшма"}']);
        DB::table('items')->insert(['id' => 2, 'share_item_id' => 2]);
        DB::table('backpacks')->insert(['user_id' => 1, 'item_id' => 2, 'count' => 1]);
        $this->post($deposit, ['item_id' => 1, 'quantity' => 4])->assertStatus(303);
        $this->postJson($deposit, ['item_id' => 2, 'quantity' => 1])->assertUnprocessable();

        $withdraw = route('items.container.withdraw', ['id' => 201, 'itemId' => ItemContainerEntry::query()->sole()->item_id]);
        $this->actingAs($this->economyUser(2))->postJson($withdraw, ['quantity' => 1])->assertNotFound();
        $this->actingAs($this->economyUser())->post($withdraw, ['quantity' => 4])->assertStatus(303);
        $this->postJson($withdraw, ['quantity' => 1])->assertNotFound();
        $this->assertDatabaseCount('item_container_entries', 0);
    }

    public function test_ajax_deposit_and_withdraw_return_json_and_update_the_backpack(): void
    {
        $this->withoutMiddleware()->actingAs($this->economyUser());
        $tooltips = $this->mock(ItemTooltipCollector::class);
        $tooltips->shouldReceive('collectFrom')->times(3)->andReturnSelf();
        $tooltips->shouldReceive('all')->times(3)->andReturn([]);

        $this->postJson(route('items.container.deposit', 201), ['item_id' => 1, 'quantity' => 4])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('state.capacity', __('item-container.capacity', ['used' => 1, 'total' => 1]))
            ->assertJsonPath('state.panels.contents.items.0.count', 4)
            ->assertJsonPath('state.panels.backpack.items.0.count', 6)
            ->assertJsonPath('state.tooltips', []);
        $this->assertDatabaseHas('backpacks', ['item_id' => 1, 'count' => 6]);
        $entry = ItemContainerEntry::query()->sole();

        $this->postJson(route('items.container.withdraw', ['id' => 201, 'itemId' => $entry->item_id]), ['quantity' => 4])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('hotbar_refresh', false)
            ->assertJsonPath('state.capacity', __('item-container.capacity', ['used' => 0, 'total' => 1]))
            ->assertJsonPath('state.panels.contents.items', [])
            ->assertJsonPath('state.panels.backpack.items.0.count', 10);
        $this->assertDatabaseCount('item_container_entries', 0);
        $this->assertEquals(10, DB::table('backpacks')->where('item_id', '!=', 201)->sum('count'));

        DB::table('player_slots')->insert(['player_id' => 1, 'slot_number' => 1, 'entity_type' => 'item', 'entity_id' => 1]);
        $this->postJson(route('items.container.deposit', 201), ['item_id' => 1, 'quantity' => 10])
            ->assertOk()
            ->assertJsonPath('hotbar_refresh', true)
            ->assertJsonPath('state.panels.contents.items.0.actionUrl', route('items.container.withdraw', ['id' => 201, 'itemId' => 1]))
            ->assertJsonPath('state.panels.backpack.items', []);
        $this->assertDatabaseCount('player_slots', 0);
    }

    public function test_expired_contents_do_not_block_capacity(): void
    {
        $service = app(ItemContainerService::class);
        $user = $this->economyUser();
        $service->deposit($user, 201, 1, 4);
        $expired = ItemContainerEntry::query()->sole();
        DB::table('items')->where('id', $expired->item_id)->update(['expires_at' => now()->subSecond()]);

        $this->assertCount(0, $service->contents($user, 201)['entries']);
        $service->deposit($user, 201, 1, 4);
        $this->assertCount(1, $service->contents($user, 201)['entries']);
        DB::table('items')->where('id', $expired->item_id)->delete();
        $this->assertDatabaseCount('item_container_entries', 1);
    }

    public function test_withdrawal_respects_backpack_capacity(): void
    {
        $service = app(ItemContainerService::class);
        $user = $this->economyUser();
        $service->deposit($user, 201, 1, 4);
        DB::table('share_items')->where('id', 1)->update(['is_weight' => true, 'is_stackable' => false]);

        try {
            $service->withdraw($user, 201, ItemContainerEntry::query()->sole()->item_id, 4);
            $this->fail('Expected a full-backpack validation error.');
        } catch (ValidationException $error) {
            $this->assertSame(__('item-container.backpack_full'), $error->getMessage());
        }
        $this->assertDatabaseHas('item_container_entries', ['count' => 4]);
    }

    public function test_player_can_open_container_and_has_a_post_form_for_matching_items(): void
    {
        $user = $this->economyUser();
        $user->player->setRelation('skills', collect());
        $this->withoutMiddleware()->withoutVite()->actingAs($user);
        $tooltips = $this->mock(ItemTooltipCollector::class);
        $tooltips->shouldReceive('collectFrom')->once()->andReturnSelf();
        $tooltips->shouldReceive('all')->once()->andReturn([]);
        View::share('errors', new ViewErrorBag);

        $this->get(route('items.container.show', 201))
            ->assertOk()
            ->assertSee('Лукошко')
            ->assertSee('Агат')
            ->assertSee('action="'.route('items.container.deposit', 201).'" method="post"', false)
            ->assertSee('id="item-container-app"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_admin_cannot_configure_a_container_to_accept_quest_items_or_other_containers(): void
    {
        $this->withoutMiddleware()->actingAs($this->economyUser());

        $this->postJson(route('admin.item.store'), [
            'name' => 'Лукошко', 'type' => 'container', 'container_capacity' => 10,
            'container_allowed_types' => ['quest', 'container'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['container_allowed_types.0', 'container_allowed_types.1']);
    }

    public function test_treasure_case_seeder_creates_a_personal_container_accepting_only_finished_maps(): void
    {
        $seeder = app(TreasureMapCaseSeeder::class);
        $seeder->run();
        $seeder->run();

        $case = ShareItem::query()->where('name->ru', 'Футляр для карт сокровищ')->sole();
        $this->assertSame(ShareItemType::CONTAINER, $case->type);
        $this->assertSame([ShareItemType::TREASURE_MAP->value], $case->container_allowed_types);
        $this->assertSame(50, $case->container_capacity);
        $this->assertTrue($case->is_give);
        $this->assertTrue($case->is_clan_warehouse_allowed);
        $this->assertFalse($case->is_droppable);
    }

    public function test_identical_items_merge_into_one_stack_even_when_container_is_full(): void
    {
        DB::table('share_items')->where('id', 1)->update(['is_stackable' => true]);
        $service = app(ItemContainerService::class);
        $user = $this->economyUser();

        $service->deposit($user, 201, 1, 3);
        $service->deposit($user, 201, 1, 7);

        $this->assertDatabaseCount('item_container_entries', 1);
        $this->assertDatabaseHas('item_container_entries', ['count' => 10]);
        $this->assertDatabaseMissing('items', ['id' => 1]);
        $this->assertDatabaseMissing('backpacks', ['user_id' => 1, 'count' => 10]);
    }

    public function test_mushroom_basket_seeder_creates_a_container_for_mushrooms_only(): void
    {
        $seeder = app(MushroomBasketSeeder::class);
        $seeder->run();
        $seeder->run();

        $basket = ShareItem::query()->where('name->ru', 'Лукошко для грибов')->sole();
        $this->assertSame(ShareItemType::CONTAINER, $basket->type);
        $this->assertSame([ShareItemType::MUSHROOM->value], $basket->container_allowed_types);
        $this->assertSame(20, $basket->container_capacity);
    }

    public function test_withdrawn_portions_stack_back_into_one_backpack_cell(): void
    {
        DB::table('share_items')->where('id', 1)->update(['is_stackable' => true]);
        $service = app(ItemContainerService::class);
        $service->deposit($this->economyUser(), 201, 1, 10);
        $entry = ItemContainerEntry::query()->sole();

        $service->withdraw($this->economyUser(), 201, $entry->item_id, 3);
        $service->withdraw($this->economyUser(), 201, $entry->item_id, 3);
        $service->withdraw($this->economyUser(), 201, $entry->item_id, 4);

        $rows = DB::table('backpacks')->where('item_id', '!=', 201)->get();
        $this->assertCount(1, $rows);
        $this->assertSame(10, (int) $rows->sole()->count);
        $this->assertDatabaseCount('item_container_entries', 0);
        $this->assertSame(2, DB::table('items')->count());
    }

    public function test_container_can_be_transferred_only_when_all_contents_allow_it(): void
    {
        $service = app(ItemContainerService::class);
        $service->deposit($this->economyUser(), 201, 1, 4);
        DB::table('share_items')->where('id', 1)->update(['is_give' => true, 'is_clan_warehouse_allowed' => false]);

        $this->assertTrue(ItemContainerEntry::contentsAllow(201, 'is_give'));
        $this->assertFalse(ItemContainerEntry::contentsAllow(201, 'is_clan_warehouse_allowed'));
        $this->assertTrue(ItemContainerEntry::contentsAllow(999, 'is_clan_warehouse_allowed'));
    }

    public function test_resource_containers_seeder_creates_one_container_per_gathering_type(): void
    {
        $seeder = app(ResourceContainersSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertSame(
            ['Вязанка лесоруба' => 'wood', 'Короб травника' => 'plant', 'Мешочек самоцветов' => 'precious_gem'],
            ShareItem::query()->where('type', ShareItemType::CONTAINER)->where('container_capacity', 20)->get()
                ->mapWithKeys(fn (ShareItem $item): array => [$item->getTranslation('name', 'ru') => $item->container_allowed_types[0]])
                ->sortKeys()->all(),
        );
    }
}
