<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Location;

use App\Modules\Location\Application\UseCases\GetMapsPage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class MapsPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name_legacy')->nullable();
            $table->json('name')->nullable();
            $table->string('slug')->nullable();
            $table->boolean('has_gathering_field')->default(false);
        });
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id');
        });
    }

    public function test_hidden_maps_and_their_locations_are_not_listed(): void
    {
        DB::table('maps')->insert([
            ['id' => 1, 'name_legacy' => null, 'name' => '{"ru": "Нейрин", "uk": "Нейрін"}', 'slug' => 'nejrin'],
            ['id' => 2, 'name_legacy' => null, 'name' => '{"ru": "Шепчущий Лес", "uk": "Шепітний Ліс"}', 'slug' => 'les'],
            ['id' => 3, 'name_legacy' => 'god_treasury:tier1_1', 'name' => '{"ru": "Сокровищница богов", "uk": "Скарбниця богів"}', 'slug' => 'gt'],
        ]);
        // Миграция добавляет колонку и сама прячет карты сокровищницы.
        (require database_path('migrations/2026_12_20_120000_add_is_listed_to_maps.php'))->up();
        DB::table('maps')->where('id', 2)->update(['is_listed' => false]);
        DB::table('locations')->insert([['map_id' => 1], ['map_id' => 1], ['map_id' => 2], ['map_id' => 3]]);

        $page = app(GetMapsPage::class)->execute();

        $this->assertSame(1, $page->mapsCount);
        $this->assertSame(2, $page->locationsCount);
        $this->assertSame([1], array_map(static fn ($node): int => $node->id, $page->roots));
    }
}
