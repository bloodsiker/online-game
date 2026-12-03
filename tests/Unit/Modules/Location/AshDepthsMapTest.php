<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Location;

use App\Modules\Interface\Application\MapGrid\StaticMapGridFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class AshDepthsMapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.ash_depths_test', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]);
        config()->set('database.default', 'ash_depths_test');
        DB::purge('ash_depths_test');
        self::assertSame('sqlite', DB::connection()->getDriverName());
        self::assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('folder');
            $table->string('slug');
        });
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('map_id')->constrained('maps');
            $table->text('name')->nullable();
            $table->text('description')->nullable();
            foreach (['north', 'east', 'south', 'west'] as $direction) {
                $table->foreignId($direction)->nullable()->constrained('locations');
            }
            $table->timestamps();
        });
        DB::table('maps')->insert([['id' => 16, 'folder' => 'subcity/ash_foothills', 'slug' => '6BJcCXXPZR'], ['id' => 17, 'folder' => 'subcity/ash_depths', 'slug' => 'gB2ZCmgTJl']]);
        DB::table('locations')->insert(['id' => 1699, 'map_id' => 16, 'name' => 'Existing']);
    }

    private function migrateMap(): void
    {
        (require base_path('database/migrations/2026_12_03_180000_create_ash_depths_locations.php'))->up();
    }

    public function test_image_layout_creates_one_connected_graph_with_reciprocal_passages(): void
    {
        $this->migrateMap();
        $locations = DB::table('locations')->where('map_id', 17)->get()->keyBy('id');
        self::assertCount(313, $locations);
        self::assertSame(1761, DB::table('locations')->where('id', 1699)->value('north'));
        self::assertSame(1699, $locations[1761]->south);
        $opposites = ['north' => 'south', 'east' => 'west', 'south' => 'north', 'west' => 'east'];
        $passages = 0;
        foreach ($locations as $id => $location) {
            foreach ($opposites as $direction => $opposite) {
                $next = $location->{$direction};
                if ($next === null || $next === 1699) {
                    continue;
                }
                self::assertTrue($locations->has($next));
                self::assertSame($id, $locations[$next]->{$opposite});
                $passages++;
            }
        }
        self::assertSame(660, $passages);
        $visited = [];
        $todo = [1761];
        while ($todo !== []) {
            $id = array_pop($todo);
            if (isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            foreach ($opposites as $direction => $opposite) {
                $next = $locations[$id]->{$direction};
                if ($next !== null && $locations->has($next) && ! isset($visited[$next])) {
                    $todo[] = $next;
                }
            }
        }
        self::assertCount(313, $visited);
        self::assertNull($locations[2072]->north);
        self::assertNull($locations[2073]->north);
    }

    public function test_rendered_grid_ids_and_borders_match_database_passages(): void
    {
        $this->migrateMap();
        $factory = new StaticMapGridFactory;
        $grid = $factory->make('subcity/ash_depths');
        $ids = [];
        foreach ($grid->rows as $row) {
            foreach ($row as $cell) {
                if ($cell) {
                    $ids[] = $cell->locationId;
                }
            }
        }
        sort($ids);
        self::assertSame(range(1761, 2073), $ids);
        self::assertSame('south', $grid->rows[27][18]->exitDirection);
        self::assertStringContainsString('1699', $grid->rows[27][18]->exitHref);
        $layout = require resource_path('data/maps/ash_depths.php');
        foreach ($layout['cells'] as $row => $columns) {
            foreach ($columns as $column => [$id, $borders]) {
                $location = DB::table('locations')->where('id', $id)->first();
                foreach (['north' => [-1, 0, 'bt'], 'east' => [0, 1, 'br'], 'south' => [1, 0, 'bb'], 'west' => [0, -1, 'bl']] as $side => [$dr, $dc, $border]) {
                    $expected = ! in_array($border, explode(' ', $borders), true) ? ($layout['cells'][$row + $dr][$column + $dc][0] ?? null) : null;
                    if ($id === 1761 && $side === 'south') {
                        $expected = 1699;
                    }
                    self::assertSame($expected, $location->{$side});
                }
            }
        }
        self::assertTrue($factory->make('subcity/ash_foothills')->hasLocation(1699));
    }

    public function test_occupied_id_aborts_without_changing_existing_locations(): void
    {
        DB::table('locations')->insert(['id' => 1800, 'map_id' => 16, 'name' => 'Keep me']);
        try {
            $this->migrateMap();
            self::fail('Occupied IDs must not be overwritten.');
        } catch (\RuntimeException) {
            self::assertSame('Keep me', DB::table('locations')->where('id', 1800)->value('name'));
            self::assertSame(0, DB::table('locations')->where('map_id', 17)->count());
            self::assertNull(DB::table('locations')->where('id', 1699)->value('north'));
        }
    }
}
