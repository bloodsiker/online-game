<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Clan;

use App\Modules\Clan\Application\UseCases\ContributeClanWarehouseBuild;
use App\Modules\Clan\Application\UseCases\GetClanWarehouseBuildPage;
use App\Modules\Clan\Application\UseCases\UpgradeClanWarehouse;
use App\Modules\Clan\Domain\Models\Clan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Support\CreatesEconomyFixture;
use Tests\TestCase;

class ClanWarehouseBuildTest extends TestCase
{
    use CreatesEconomyFixture;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createEconomyTables();
        Schema::create('item_on_locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
        });
        (require database_path('migrations/2026_12_17_100000_create_clan_warehouse_upgrades.php'))->up();
        $this->seedEconomyFixture();

        DB::table('clans')->update(['warehouse_capacity' => 50]);
        DB::table('clan_warehouse_levels')->insert(['id' => 1, 'level' => 2, 'capacity' => 75, 'money' => 100]);
        DB::table('clan_warehouse_level_items')->insert(['clan_warehouse_level_id' => 1, 'share_item_id' => 1, 'count' => 10]);
        DB::table('items')->insert(['id' => 2, 'share_item_id' => 1]);
        DB::table('backpacks')->insert(['id' => 2, 'user_id' => 2, 'item_id' => 2, 'count' => 10]);
    }

    public function test_contributions_are_capped_and_tracked_per_player(): void
    {
        $message = app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(1), [0 => 60, 1 => 4]);

        $this->assertStringContainsString('Агат × 4', $message);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 40]);
        $this->assertDatabaseHas('backpacks', ['id' => 1, 'count' => 6]);
        $this->assertDatabaseHas('clan_warehouse_contributions', ['user_id' => 1, 'share_item_id' => 0, 'amount' => 60]);
        $this->assertDatabaseHas('clan_warehouse_contributions', ['user_id' => 1, 'share_item_id' => 1, 'amount' => 4]);
        $this->assertDatabaseHas('clans', ['id' => 1, 'warehouse_level' => 1, 'warehouse_capacity' => 50]);

        // Второй игрок хочет сдать больше, чем осталось: берётся только недостающее.
        $message = app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(2), [0 => 100, 1 => 10]);

        $this->assertStringContainsString('можно поднять уровень', $message);
        $this->assertDatabaseHas('users', ['id' => 2, 'money' => 60]);
        $this->assertDatabaseHas('backpacks', ['id' => 2, 'count' => 4]);
        $this->assertDatabaseHas('clans', ['id' => 1, 'warehouse_level' => 1, 'warehouse_capacity' => 50]);
        $this->assertTrue(app(GetClanWarehouseBuildPage::class)->execute($this->economyUser(2), Clan::findOrFail(1), null, '/build')['canUpgrade']);

        $this->assertStringContainsString('уровня 2', app(UpgradeClanWarehouse::class)->execute($this->economyUser(2)));
        $this->assertDatabaseHas('clans', ['id' => 1, 'warehouse_level' => 2, 'warehouse_capacity' => 75]);
        $this->assertDatabaseHas('clan_logs', ['action' => 'warehouse_upgraded', 'details' => '2']);

        $page = app(GetClanWarehouseBuildPage::class)->execute($this->economyUser(1), Clan::findOrFail(1), 2, '/build');
        $this->assertSame(100.0, $page['percent']);
        $this->assertTrue($page['isBuilt']);
        $shares = array_column($page['contributors'], 'percent', 'name');
        // Игрок 1: 60% монет и 40% предметов → 50%; игрок 2: 40% и 60% → 50%.
        $this->assertSame(['Leader' => 50.0, 'Member' => 50.0], $shares);
    }

    public function test_whole_stack_is_consumed_and_maxed_clan_cannot_contribute(): void
    {
        app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(1), [0 => 100, 1 => 10]);
        app(UpgradeClanWarehouse::class)->execute($this->economyUser(1));

        $this->assertDatabaseMissing('backpacks', ['id' => 1]);
        $this->assertDatabaseMissing('items', ['id' => 1]);
        $this->assertDatabaseHas('clans', ['id' => 1, 'warehouse_level' => 2]);

        $this->expectException(RuntimeException::class);
        app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(2), [0 => 10]);
    }

    public function test_nothing_to_give_is_rejected_without_changes(): void
    {
        DB::table('users')->where('id', 3)->update(['money' => 0]);
        DB::table('clan_members')->insert(['id' => 3, 'clan_id' => 1, 'user_id' => 3, 'role_id' => 2]);

        try {
            app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(3), [0 => 10, 1 => 5]);
            $this->fail('Empty contribution accepted.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Нечего сдать', $e->getMessage());
        }
        $this->assertDatabaseCount('clan_warehouse_contributions', 0);
    }

    public function test_upgrade_requires_all_resources(): void
    {
        app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(1), [0 => 100, 1 => 9]);

        try {
            app(UpgradeClanWarehouse::class)->execute($this->economyUser(1));
            $this->fail('Upgrade without resources accepted.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('не все ресурсы', $e->getMessage());
        }
        $this->assertDatabaseHas('clans', ['id' => 1, 'warehouse_level' => 1, 'warehouse_capacity' => 50]);
        $this->assertDatabaseCount('clan_logs', 0);
    }

    public function test_unpaid_tax_blocks_contributions(): void
    {
        DB::table('clans')->update(['tax_paid_until' => now()->subDay()]);

        $this->expectException(RuntimeException::class);
        app(ContributeClanWarehouseBuild::class)->execute($this->economyUser(1), [0 => 10]);
    }
}
