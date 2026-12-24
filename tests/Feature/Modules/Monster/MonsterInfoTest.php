<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Monster;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MonsterInfoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        $this->createTables();
    }

    public function test_info_page_shows_each_habitat_map_only_once(): void
    {
        DB::table('maps')->insert([
            ['id' => 1, 'name' => 'Гранитный Перевал'],
            ['id' => 2, 'name' => 'Шепчущий Лес'],
        ]);
        DB::table('locations')->insert([
            ['id' => 10, 'map_id' => 1, 'name' => 'Каменный Хребет'],
            ['id' => 11, 'map_id' => 1, 'name' => 'Крутой Склон'],
            ['id' => 12, 'map_id' => 2, 'name' => 'Лесная Тропа'],
            ['id' => 13, 'map_id' => null, 'name' => 'Без карты'],
        ]);
        DB::table('monsters')->insert([
            'id' => 103,
            'name' => 'Каменный Голем',
            'lvl' => 10,
            'hp' => 100,
            'armor' => 5,
            'magic_resistance' => 8,
            'dodge' => 0,
            'critical' => 0,
            'min_dmg' => 10,
            'max_dmg' => 20,
            'aggression' => 0,
            'exp' => 50,
            'min_money' => 0,
            'max_money' => 0,
            'is_boss' => false,
        ]);
        DB::table('monster_on_locations')->insert([
            'id' => 5032,
            'monster_id' => 103,
            'location_id' => 10,
        ]);
        DB::table('effects')->insert([
            'id' => 1,
            'name' => 'Кровотечение',
            'slug' => 'monster_bleed',
            'type' => 'debuff',
            'image' => 'effects/bleed.png',
        ]);
        DB::table('monster_effects')->insert([
            'monster_id' => 103,
            'effect_id' => 1,
            'chance' => 12,
            'duration_seconds' => 20,
            'trigger_on_hit' => true,
        ]);
        DB::table('boss_mechanics')->insert([
            'monster_id' => 103,
            'mechanic_type' => 'enrage',
            'trigger_hp_percent' => 30,
            'is_active' => true,
            'priority' => 1,
        ]);
        DB::table('location_has_monsters')->insert([
            ['location_id' => 10, 'monster_id' => 103, 'aggression' => null],
            ['location_id' => 11, 'monster_id' => 103, 'aggression' => null],
            ['location_id' => 12, 'monster_id' => 103, 'aggression' => null],
            ['location_id' => 13, 'monster_id' => 103, 'aggression' => null],
        ]);

        $response = $this->get(route('info.monster', ['id' => 5032]));
        $content = $response->getContent();

        $response->assertOk();
        $response->assertSeeText('Карты обитания');
        $response->assertSeeText('Броня');
        $response->assertSeeText('Магическое сопротивление');
        $response->assertSeeText('Эффекты');
        $response->assertSeeText('Фазы боя');
        $response->assertSee('effects/bleed.png', false);
        $response->assertSee('data-tooltip-type="Эффект"', false);
        $response->assertSee('data-tooltip-type="Умение"', false);
        $response->assertSee('monster_ability_tooltip.js', false);
        $response->assertSeeText('8');
        $response->assertSeeText('Гранитный Перевал, Шепчущий Лес');
        $this->assertSame(1, substr_count($content, 'Гранитный Перевал'));
        $this->assertSame(1, substr_count($content, 'Шепчущий Лес'));
        $response->assertDontSeeText('Без карты');
    }

    public function test_catalog_info_page_uses_monster_id(): void
    {
        DB::table('maps')->insert(['id' => 1, 'name' => 'Гранитный Перевал']);
        DB::table('locations')->insert(['id' => 10, 'map_id' => 1, 'name' => 'Каменный Хребет']);
        DB::table('monsters')->insert([
            'id' => 103,
            'name' => 'Каменный Голем',
            'lvl' => 10,
            'hp' => 100,
            'armor' => 5,
            'magic_resistance' => 8,
            'dodge' => 0,
            'critical' => 0,
            'min_dmg' => 10,
            'max_dmg' => 20,
            'aggression' => 0,
            'exp' => 50,
            'min_money' => 0,
            'max_money' => 0,
            'is_boss' => false,
        ]);
        DB::table('location_has_monsters')->insert([
            'location_id' => 10,
            'monster_id' => 103,
            'aggression' => null,
        ]);

        $response = $this->get(route('info.monster.catalog', ['id' => 103]));

        $response->assertOk();
        $response->assertSeeText('Каменный Голем');
        $response->assertSeeText('Гранитный Перевал');
        $this->get(route('info.monster.catalog', ['id' => '00103']))->assertOk();
    }

    public function test_invalid_monster_ids_return_not_found(): void
    {
        foreach (['info.monster', 'info.monster.catalog'] as $name) {
            foreach (['invalid', '1e2', PHP_INT_MAX.'0'] as $id) {
                $this->get(route($name, ['id' => $id]))->assertNotFound();
            }
        }
    }

    private function createTables(): void
    {
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id')->nullable();
            $table->string('name');
        });

        Schema::create('monsters', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_power')->default(0);
            $table->json('element_resists')->nullable();
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('lvl');
            $table->unsignedInteger('hp');
            $table->unsignedInteger('armor');
            $table->unsignedInteger('magic_resistance')->default(0);
            $table->unsignedInteger('dodge');
            $table->unsignedInteger('critical');
            $table->double('min_dmg');
            $table->double('max_dmg');
            $table->unsignedInteger('aggression');
            $table->unsignedInteger('exp');
            $table->unsignedInteger('min_money');
            $table->unsignedInteger('max_money');
            $table->boolean('is_boss');
            $table->timestamps();
        });

        Schema::create('monster_on_locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('monster_id');
            $table->unsignedBigInteger('location_id')->nullable();
        });

        Schema::create('location_has_monsters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('monster_id');
            $table->unsignedInteger('aggression')->nullable();
        });

        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
        });

        Schema::create('monster_has_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('monster_id');
            $table->unsignedBigInteger('share_item_id');
            $table->double('drop_chance')->default(0);
            $table->unsignedInteger('min_count')->default(1);
            $table->unsignedInteger('max_count')->default(1);
        });

        Schema::create('effects', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->string('type');
            $table->string('active_type')->nullable();
            $table->string('image')->nullable();
        });

        Schema::create('monster_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('monster_id');
            $table->unsignedBigInteger('effect_id');
            $table->decimal('chance', 5, 2)->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('power_percent', 5, 2)->nullable();
            $table->boolean('trigger_on_hit')->default(false);
            $table->timestamps();
        });

        Schema::create('boss_mechanics', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('monster_id');
            $table->string('mechanic_type');
            $table->string('image')->nullable();
            $table->unsignedInteger('trigger_hp_percent')->nullable();
            $table->unsignedInteger('trigger_turn')->nullable();
            $table->json('config')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
}
