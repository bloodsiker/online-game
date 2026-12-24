<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Structure\Warehouse;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\DTOs\WarehousePageDTO;
use App\Modules\Structure\Warehouse\Application\UseCases\GetRemoteWarehousePage;
use App\Modules\Structure\Warehouse\Application\UseCases\GetTakePage;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use App\Modules\Structure\Warehouse\Presentation\Services\WarehousePagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Database\Seeders\CarrigmoreWarehousesSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RemoteWarehouseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('structures', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->text('name');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->boolean('is_active')->default(true);
        });
        (require database_path('migrations/2026_12_02_120000_add_warehouse_networks.php'))->up();
        (require database_path('migrations/2026_12_02_150000_create_warehouse_delivery_routes.php'))->up();
        foreach (['maps', 'locations'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->text('name');
                if ($name === 'locations') {
                    $table->unsignedBigInteger('map_id')->nullable();
                    foreach (['north', 'south', 'east', 'west', 'up', 'down'] as $direction) {
                        $table->unsignedBigInteger($direction)->nullable();
                    }
                }
            });
        }
        Schema::create('clan_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('clan_id');
            $table->unsignedBigInteger('structure_id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('depositor_user_id')->nullable();
            $table->integer('count');
            $table->unsignedBigInteger('delivery_id')->nullable();
            $table->timestamps();
        });
        foreach (['items', 'users'] as $name) {
            Schema::create($name, fn (Blueprint $table) => $table->id());
        }
        DB::table('warehouse_networks')->insert([['id' => 1, 'name' => 'Города'], ['id' => 2, 'name' => 'Другая сеть']]);
        DB::table('structures')->insert([
            ['id' => 1, 'type' => 'warehouse', 'name' => 'Текущее', 'location_id' => 47, 'warehouse_network_id' => 1, 'is_active' => true],
            ['id' => 2, 'type' => 'warehouse', 'name' => 'Другой город', 'location_id' => 1705, 'warehouse_network_id' => 1, 'is_active' => true],
            ['id' => 3, 'type' => 'warehouse', 'name' => 'Чужая сеть', 'location_id' => 5, 'warehouse_network_id' => 2, 'is_active' => true],
            ['id' => 4, 'type' => 'clan_warehouse', 'name' => 'Клан на месте', 'location_id' => 47, 'warehouse_network_id' => 1, 'is_active' => true],
            ['id' => 5, 'type' => 'clan_warehouse', 'name' => 'Клан в другом городе', 'location_id' => 1705, 'warehouse_network_id' => 1, 'is_active' => true],
            ['id' => 6, 'type' => 'warehouse', 'name' => 'Закрыто', 'location_id' => 1706, 'warehouse_network_id' => 1, 'is_active' => false],
        ]);
    }

    private function user(): User
    {
        return (new User)->forceFill(['id' => 10, 'location_id' => 47, 'money' => 50, 'diamond' => 2]);
    }

    private function service(?GetTakePage $getTake = null): GetRemoteWarehousePage
    {
        $collector = $this->createMock(ItemTooltipCollector::class);
        $collector->method('all')->willReturn([]);

        return new GetRemoteWarehousePage($getTake ?? $this->createMock(GetTakePage::class), app(WarehousePagePresenter::class), $collector);
    }

    public function test_network_only_links_active_warehouses_of_the_same_type(): void
    {
        $this->assertSame([2], WarehouseNetwork::linkedWarehouses(Structure::find(1))->pluck('id')->all());
        $this->assertSame([5], WarehouseNetwork::linkedWarehouses(Structure::find(4))->pluck('id')->all());
    }

    public function test_personal_preview_uses_the_current_owner_and_has_no_transfer_action(): void
    {
        $user = $this->user();
        $getTake = $this->createMock(GetTakePage::class);
        $getTake->expects($this->once())->method('execute')->with($user, $this->callback(fn ($warehouse) => $warehouse->id === 2))
            ->willReturn(new WarehousePageDTO(2, 50, 2, 0, 20, [], ''));
        $page = $this->service($getTake)->execute($user, Structure::find(1), 2);
        $this->assertSame('remote', $page['mode']);
        $this->assertNull($page['actionUrl']);
        $this->assertSame(2, $page['remoteWarehouseId']);
        $this->assertStringContainsString('/warehouse/1', $page['tabs'][0]['url']);
    }

    public function test_remote_preview_requires_presence_at_the_source(): void
    {
        $user = $this->user();
        $user->location_id = 99;
        $this->expectException(HttpException::class);
        $this->service()->execute($user, Structure::find(1), 2);
    }

    public function test_remote_preview_rejects_an_unrelated_network(): void
    {
        $this->expectException(ModelNotFoundException::class);
        $this->service()->execute($this->user(), Structure::find(1), 3);
    }

    public function test_remote_clan_preview_only_contains_items_of_the_current_clan_and_city(): void
    {
        $user = $this->user();
        $clan = (new Clan)->forceFill(['id' => 7, 'name' => 'Наш клан', 'warehouse_capacity' => 30, 'tax_paid_until' => now()->addDay()]);
        $user->setRelation('clanMembership', (new ClanMember)->setRelation('clan', $clan));
        DB::table('clan_warehouses')->insert([
            ['clan_id' => 7, 'structure_id' => 5, 'count' => 3],
            ['clan_id' => 8, 'structure_id' => 5, 'count' => 99],
            ['clan_id' => 7, 'structure_id' => 4, 'count' => 50],
        ]);
        $page = $this->service()->execute($user, Structure::find(4), 5);
        $this->assertSame([3], array_column($page['items'], 'count'));
        $this->assertNull($page['actionUrl']);
    }

    public function test_clan_preview_requires_membership_and_paid_tax(): void
    {
        $user = $this->user();
        $clan = (new Clan)->forceFill(['id' => 7, 'tax_paid_until' => now()->subDay()]);
        $user->setRelation('clanMembership', (new ClanMember)->setRelation('clan', $clan));
        $this->expectException(HttpException::class);
        $this->service()->execute($user, Structure::find(4), 5);
    }

    public function test_remote_routes_do_not_accept_post_requests(): void
    {
        foreach (['warehouse.remote', 'clan.warehouse.remote', 'clan.storage'] as $name) {
            $this->assertSame(['GET', 'HEAD'], app('router')->getRoutes()->getByName($name)->methods());
        }
    }

    public function test_clan_storage_lists_only_the_current_clans_stored_items_across_cities(): void
    {
        $this->withoutMiddleware();
        $this->withoutExceptionHandling();
        Schema::table('items', fn (Blueprint $table) => $table->unsignedBigInteger('share_item_id'));
        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('name');
            $table->string('type');
        });
        Schema::create('share_recipes', fn (Blueprint $table) => $table->unsignedBigInteger('share_item_id'));
        Schema::create('treasure_hunts', fn (Blueprint $table) => $table->unsignedBigInteger('map_item_id'));
        Schema::table('users', fn (Blueprint $table) => $table->string('name'));
        DB::table('users')->insert(['id' => 15, 'name' => 'Энки']);
        DB::table('share_items')->insert(['id' => 1, 'name' => 'Реликт', 'type' => 'resource']);
        DB::table('items')->insert(['id' => 1, 'share_item_id' => 1]);
        DB::table('clan_warehouses')->insert([
            ['clan_id' => 7, 'structure_id' => 4, 'item_id' => 1, 'count' => 3, 'delivery_id' => null, 'depositor_user_id' => 15],
            ['clan_id' => 7, 'structure_id' => 5, 'item_id' => 1, 'count' => 5, 'delivery_id' => null, 'depositor_user_id' => null],
            ['clan_id' => 7, 'structure_id' => 5, 'item_id' => 1, 'count' => 99, 'delivery_id' => 1, 'depositor_user_id' => null],
            ['clan_id' => 8, 'structure_id' => 5, 'item_id' => 1, 'count' => 99, 'delivery_id' => null, 'depositor_user_id' => null],
        ]);
        $collector = $this->mock(ItemTooltipCollector::class);
        $collector->shouldReceive('collectFrom')->andReturnSelf();
        $collector->shouldReceive('all')->andReturn([]);
        $user = $this->user();
        $user->location_id = 99;
        $clan = (new Clan)->forceFill(['id' => 7, 'tax_paid_until' => now()->addDay()]);
        $user->setRelation('clanMembership', (new ClanMember)->setRelation('clan', $clan));
        $this->actingAs($user)->getJson(route('clan.storage', ['clan_id' => 8]))->assertOk()
            ->assertJsonPath('tab', 'storage')
            ->assertJsonCount(2, 'data.warehouses')
            ->assertJsonCount(1, 'data.warehouses.0.items')
            ->assertJsonPath('data.warehouses.0.items.0.count', 3)
            ->assertJsonPath('data.warehouses.0.items.0.depositor.name', 'Энки')
            ->assertJsonPath('data.warehouses.0.items.0.depositor.url', route('info.user', 15))
            ->assertJsonCount(1, 'data.warehouses.1.items')
            ->assertJsonPath('data.warehouses.1.items.0.count', 5)
            ->assertJsonPath('data.warehouses.1.items.0.depositor', null)
            ->assertJsonMissingPath('data.actionUrl');

        $clan->tax_paid_until = now()->subDay();
        $this->getJson(route('clan.storage'))->assertOk()
            ->assertJsonPath('data.message', __('clan.warehouse_tax_required'))
            ->assertJsonCount(0, 'data.warehouses');
    }

    public function test_city_installation_copies_actions_and_does_not_duplicate_structures(): void
    {
        Schema::table('structures', function (Blueprint $table): void {
            $table->unsignedBigInteger('npc_id')->nullable();
            $table->unsignedBigInteger('dungeon_id')->nullable();
            $table->timestamps();
        });
        Schema::create('share_actions', fn (Blueprint $table) => $table->id());
        Schema::create('structure_actions', function (Blueprint $table): void {
            $table->unsignedBigInteger('structure_id');
            $table->unsignedBigInteger('share_action_id');
            $table->boolean('is_active');
        });
        DB::table('locations')->insert(['id' => 1615, 'name' => 'Тихий Двор']);
        DB::table('share_actions')->insert(['id' => 1]);
        DB::table('structure_actions')->insert([
            ['structure_id' => 1, 'share_action_id' => 1, 'is_active' => true],
            ['structure_id' => 4, 'share_action_id' => 1, 'is_active' => true],
        ]);
        $seeder = new CarrigmoreWarehousesSeeder;
        $seeder->run();
        $originalIds = Structure::query()->where('location_id', 1615)->pluck('id')->all();
        DB::table('structures')->whereIn('id', $originalIds)->update(['location_id' => 1629]);
        $seeder->run();
        $this->assertSame($originalIds, Structure::query()->where('location_id', 1615)->pluck('id')->all());
        $seeder->run();
        $warehouses = Structure::query()->where('location_id', 1615)->with('actions')->get();
        $this->assertCount(2, $warehouses);
        $this->assertSame(['clan_warehouse', 'warehouse'], $warehouses->pluck('type')->sort()->values()->all());
        foreach ($warehouses as $warehouse) {
            $this->assertSame(1, (int) $warehouse->warehouse_network_id);
            $this->assertCount(1, $warehouse->actions);
            $this->assertTrue((bool) $warehouse->actions->first()->pivot->is_active);
        }
    }
}
