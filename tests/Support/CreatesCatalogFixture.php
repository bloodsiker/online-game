<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CreatesCatalogFixture
{
    private function createCatalogTables(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('users', fn (Blueprint $table) => $table->id());
        (require database_path('migrations/2024_09_03_081326_create_maps_table.php'))->up();
        // Карта показывается игрокам только с is_listed (миграция 2026_12_20_120000_add_is_listed_to_maps).
        Schema::table('maps', fn (Blueprint $table) => $table->boolean('is_listed')->default(true));
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id')->nullable()->constrained();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2024_09_03_132627_create_items_table.php'))->up();
        Schema::table('share_items', function (Blueprint $table): void {
            $table->boolean('is_auction_sellable')->default(false);
            $table->boolean('is_clan_warehouse_allowed')->default(true);
            $table->boolean('is_warehouse_allowed')->default(true);
            $table->boolean('is_stackable')->default(false);
            $table->boolean('is_use')->default(false);
            $table->string('weapon_type')->nullable();
        });
        (require database_path('migrations/2024_09_03_191401_create_monsters_table.php'))->up();
    }
}
