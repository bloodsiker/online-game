<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Structure\Warehouse;

use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryFee;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryService;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\EloquentWarehouseInventoryRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WarehouseDeliveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->integer('location_id');
            $table->integer('money');
            $table->integer('warehouse_count')->default(20);
            $table->timestamps();
        });
        Schema::create('clans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('warehouse_level')->default(1);
            $table->id();
            $table->string('name');
            $table->integer('warehouse_capacity');
            $table->timestamp('tax_paid_until')->nullable();
        });
        Schema::create('clan_members', function (Blueprint $table): void {
            $table->id();
            $table->integer('user_id');
            $table->integer('clan_id');
            $table->integer('role_id');
        });
        Schema::create('clan_roles', function (Blueprint $table): void {
            $table->id();
            $table->integer('clan_id');
            $table->integer('permissions');
        });
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            foreach (['north', 'south', 'east', 'west', 'up', 'down'] as $direction) {
                $table->unsignedBigInteger($direction)->nullable();
            }
        });
        Schema::create('structures', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('location_id');
            $table->boolean('is_active')->default(true);
        });
        (require database_path('migrations/2026_12_02_120000_add_warehouse_networks.php'))->up();
        Schema::create('share_actions', function (Blueprint $table): void {
            $table->id();
            $table->string('alias');
        });
        Schema::create('structure_actions', function (Blueprint $table): void {
            $table->integer('structure_id');
            $table->integer('share_action_id');
            $table->boolean('is_active');
        });
        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->integer('price');
        });
        Schema::create('items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
            $table->id();
            $table->integer('share_item_id');
            $table->integer('upgrade_lvl')->default(0);
            $table->string('engraving')->nullable();
        });
        Schema::create('share_recipes', function (Blueprint $table): void {
            $table->id();
            $table->integer('share_item_id');
        });
        foreach (['warehouses', 'clan_warehouses'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->integer($name === 'warehouses' ? 'user_id' : 'clan_id');
                if ($name === 'clan_warehouses') {
                    $table->integer('depositor_user_id')->nullable();
                }
                $table->integer('structure_id');
                $table->integer('item_id');
                $table->integer('count');
                $table->timestamps();
            });
        }
        Schema::create('clan_warehouse_logs', function (Blueprint $table): void {
            $table->id();
            $table->integer('clan_id');
            $table->integer('user_id');
            $table->integer('structure_id');
            $table->integer('item_id');
            $table->integer('count');
            $table->string('action');
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_02_130000_add_warehouse_deliveries.php'))->up();
        (require database_path('migrations/2026_12_02_140000_add_speed_choice_to_warehouse_deliveries.php'))->up();
        (require database_path('migrations/2026_12_02_150000_create_warehouse_delivery_routes.php'))->up();
        DB::table('users')->insert(['id' => 1, 'location_id' => 1615, 'money' => 1000, 'warehouse_count' => 20]);
        DB::table('warehouse_networks')->insert(['id' => 1, 'name' => 'Сеть']);
        DB::table('locations')->insert([['id' => 47, 'name' => 'Нейрин'], ['id' => 1615, 'name' => 'Карригмор']]);
        DB::table('structures')->insert([
            ['id' => 1, 'name' => 'Откуда', 'location_id' => 47, 'type' => 'warehouse', 'warehouse_network_id' => 1],
            ['id' => 2, 'name' => 'Куда', 'location_id' => 1615, 'type' => 'warehouse', 'warehouse_network_id' => 1],
        ]);
        DB::table('share_items')->insert(['id' => 1, 'name' => 'Предмет', 'type' => 'resource', 'price' => 125]);
        DB::table('items')->insert(['id' => 1, 'share_item_id' => 1, 'upgrade_lvl' => 13, 'engraving' => 'Особый экземпляр']);
        DB::table('warehouses')->insert(['id' => 1, 'user_id' => 1, 'structure_id' => 1, 'item_id' => 1, 'count' => 10]);
    }

    private function start(int $count = 4, ?string $requestId = null)
    {
        $user = User::query()->without('player')->findOrFail(1);

        return app(WarehouseDeliveryService::class)->create($user, 2, 1, [1 => $count], $requestId ?? (string) Str::uuid());
    }

    public function test_fee_is_ten_percent_of_the_total_rounded_up_and_zero_price_is_free(): void
    {
        $this->assertSame(0, WarehouseDeliveryFee::calculate([['price' => 0, 'count' => 100]]));
        $this->assertSame(1, WarehouseDeliveryFee::calculate([['price' => 1, 'count' => 1], ['price' => 1, 'count' => 1]]));
        $this->assertSame(50, WarehouseDeliveryFee::calculate([['price' => 125, 'count' => 4]]));
    }

    public function test_sending_reserves_space_charges_once_and_preserves_the_item_instance(): void
    {
        $id = (string) Str::uuid();
        $delivery = $this->start(4, $id);
        $retry = $this->start(4, $id);
        $this->assertSame($delivery->id, $retry->id);
        $this->assertSame(950, (int) DB::table('users')->value('money'));
        $this->assertSame(6, (int) DB::table('warehouses')->where('id', 1)->value('count'));
        $reservation = DB::table('warehouses')->where('structure_id', 2)->first();
        $this->assertSame($delivery->id, (int) $reservation->delivery_id);
        $this->assertSame(1, (int) $reservation->item_id);
        $this->assertSame(13, (int) DB::table('items')->value('upgrade_lvl'));
        $this->assertSame('Особый экземпляр', DB::table('items')->value('engraving'));
        $this->assertSame(600, $delivery->arrives_at->getTimestamp() - $delivery->created_at->getTimestamp());
        $repository = app(EloquentWarehouseInventoryRepository::class);
        $this->assertSame(1, $repository->countWarehouseItems(1, 2));
        $this->assertCount(0, $repository->getWarehouseItemsForTransfer(1, 2, [1]));
        $this->assertCount(0, $repository->getWarehouseItems(1, 2));
        $this->assertNull($repository->findWarehouseStack(1, 2, 1));
    }

    public function test_completion_works_offline_and_repeated_completion_cannot_duplicate_items(): void
    {
        $delivery = $this->start(10);
        $service = app(WarehouseDeliveryService::class);
        $this->assertFalse($service->complete($delivery));
        $this->travel($delivery->duration_seconds + 1)->seconds();
        $this->assertSame(1, $service->completeDue());
        $this->assertFalse($service->complete($delivery));
        $this->assertSame(1, DB::table('warehouses')->count());
        $row = DB::table('warehouses')->first();
        $this->assertSame(10, (int) $row->count);
        $this->assertNull($row->delivery_id);
        $this->travelBack();
    }

    public function test_second_delivery_cannot_overbook_reserved_destination_capacity(): void
    {
        DB::table('users')->update(['warehouse_count' => 1]);
        $this->start(2);
        try {
            $this->start(2);
            $this->fail('Capacity was not enforced');
        } catch (ValidationException) {
            $this->assertSame(975, (int) DB::table('users')->value('money'));
        }
        $this->assertSame(8, (int) DB::table('warehouses')->where('id', 1)->value('count'));
        $this->assertSame(1, DB::table('warehouse_deliveries')->count());
    }

    public function test_insufficient_funds_roll_back_the_entire_delivery(): void
    {
        DB::table('users')->update(['money' => 1]);
        try {
            $this->start();
            $this->fail('Funds were not checked');
        } catch (ValidationException) {
            $this->assertSame(10, (int) DB::table('warehouses')->value('count'));
        }
        $this->assertSame(0, DB::table('warehouse_deliveries')->count());
    }

    public function test_free_delivery_is_allowed_without_coins(): void
    {
        DB::table('users')->update(['money' => 0]);
        DB::table('share_items')->update(['price' => 0]);
        $delivery = $this->start();
        $this->assertSame(0, (int) $delivery->fee);
        $this->assertSame(0, (int) DB::table('users')->value('money'));
    }

    public function test_cannot_deliver_another_players_items(): void
    {
        DB::table('warehouses')->update(['user_id' => 99]);
        $this->expectException(ValidationException::class);
        $this->start();
    }

    public function test_arrival_merges_only_the_same_item_instance(): void
    {
        DB::table('warehouses')->insert(['user_id' => 1, 'structure_id' => 2, 'item_id' => 1, 'count' => 2]);
        $delivery = $this->start(4);
        $this->travel($delivery->duration_seconds + 1)->seconds();
        $this->assertTrue(app(WarehouseDeliveryService::class)->complete($delivery));
        $this->assertSame(1, DB::table('warehouses')->where('structure_id', 2)->count());
        $this->assertSame(6, (int) DB::table('warehouses')->where('structure_id', 2)->value('count'));
        $this->travelBack();
    }

    public function test_delivery_preserves_distinct_instances_of_the_same_catalog_item(): void
    {
        DB::table('items')->insert(['id' => 2, 'share_item_id' => 1, 'upgrade_lvl' => 20]);
        DB::table('warehouses')->insert(['id' => 2, 'user_id' => 1, 'structure_id' => 1, 'item_id' => 2, 'count' => 1]);
        $delivery = app(WarehouseDeliveryService::class)->create(User::query()->without('player')->find(1), 2, 1, [1 => 2, 2 => 1], (string) Str::uuid());
        $this->assertSame(38, (int) $delivery->fee);
        $this->travel($delivery->duration_seconds + 1)->seconds();
        app(WarehouseDeliveryService::class)->complete($delivery);
        $this->assertSame([1, 2], DB::table('warehouses')->where('structure_id', 2)->orderBy('item_id')->pluck('item_id')->all());
        $this->assertSame([13, 20], DB::table('items')->orderBy('id')->pluck('upgrade_lvl')->all());
        $this->travelBack();
    }

    public function test_clan_delivery_requires_both_permissions_and_records_source_and_destination_logs(): void
    {
        DB::table('structures')->update(['type' => 'clan_warehouse']);
        DB::table('clans')->insert(['id' => 1, 'name' => 'Клан', 'warehouse_capacity' => 20, 'tax_paid_until' => now()->addDay()]);
        DB::table('clan_roles')->insert(['id' => 1, 'clan_id' => 1, 'permissions' => ClanPermission::DEPOSIT->bit()]);
        DB::table('clan_members')->insert(['user_id' => 1, 'clan_id' => 1, 'role_id' => 1]);
        DB::table('clan_warehouses')->insert(['id' => 1, 'clan_id' => 1, 'structure_id' => 1, 'item_id' => 1, 'count' => 10, 'depositor_user_id' => 1]);
        try {
            $this->start();
            $this->fail('Missing withdrawal permission');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('warehouse_deliveries')->count());
        }
        DB::table('clan_roles')->update(['permissions' => ClanPermission::DEPOSIT->bit() | ClanPermission::WITHDRAW_ITEMS->bit()]);
        $delivery = $this->start();
        $this->assertSame(['take'], DB::table('clan_warehouse_logs')->pluck('action')->all());
        $this->travel($delivery->duration_seconds + 1)->seconds();
        $this->assertTrue(app(WarehouseDeliveryService::class)->complete($delivery));
        $this->assertSame(['take', 'put'], DB::table('clan_warehouse_logs')->orderBy('id')->pluck('action')->all());
        $this->assertFalse(app(WarehouseDeliveryService::class)->complete($delivery));
        $this->assertSame(2, DB::table('clan_warehouse_logs')->count());
        $this->travelBack();
    }
}
