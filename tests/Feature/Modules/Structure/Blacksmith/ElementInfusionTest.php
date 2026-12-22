<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Structure\Blacksmith;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionRules;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ElementInfusionTest extends TestCase
{
    private const SWORD = 1;

    private const HELMET = 2;

    private const RING = 3;

    private const FIRE_STONE = 4;

    private const WATER_STONE = 5;

    private const DARK_STONE = 6;

    /** @var list<float> шансы, с которыми бросали кубик */
    private array $chances = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->integer('money')->default(1000000);
            $table->timestamps();
        });
        Schema::create('share_items', function (Blueprint $table): void {
            $table->id();
            $table->json('name');
            $table->string('type');
            $table->string('element', 16)->nullable();
            $table->timestamps();
        });
        Schema::create('share_recipes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('share_item_id');
        });
        Schema::create('share_item_stats', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('stat_type');
            $table->integer('value');
        });
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
            $table->timestamps();
        });
        Schema::create('item_element_resists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->string('element', 16);
            $table->unsignedSmallInteger('value')->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'element']);
        });
        Schema::create('backpacks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('item_id');
            $table->integer('count')->default(1);
            $table->integer('equipped')->default(0);
            $table->timestamps();
        });

        DB::table('users')->insert(['id' => 1, 'name' => 'Hero']);
        DB::table('share_items')->insert([
            ['id' => self::SWORD, 'name' => json_encode(['ru' => 'Меч']), 'type' => 'weapon', 'element' => null],
            ['id' => self::HELMET, 'name' => json_encode(['ru' => 'Шлем']), 'type' => 'helmet', 'element' => null],
            ['id' => self::RING, 'name' => json_encode(['ru' => 'Кольцо']), 'type' => 'ring', 'element' => null],
            ['id' => self::FIRE_STONE, 'name' => json_encode(['ru' => 'Камень огня']), 'type' => 'element_stone', 'element' => 'fire'],
            ['id' => self::WATER_STONE, 'name' => json_encode(['ru' => 'Камень воды']), 'type' => 'element_stone', 'element' => 'water'],
            ['id' => self::DARK_STONE, 'name' => json_encode(['ru' => 'Камень тьмы']), 'type' => 'element_stone', 'element' => 'dark'],
        ]);
        foreach (range(1, 6) as $id) {
            DB::table('items')->insert(['id' => $id, 'share_item_id' => $id]);
            DB::table('backpacks')->insert(['id' => $id, 'user_id' => 1, 'item_id' => $id, 'count' => $id >= self::FIRE_STONE ? 3 : 1]);
        }
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_first_fire_stone_gives_weapon_fire_five_and_costs_stone_and_gold(): void
    {
        $result = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::SWORD), Backpack::findOrFail(self::FIRE_STONE));

        $this->assertTrue($result['success'], $result['message']);
        $this->assertDatabaseHas('items', ['id' => self::SWORD, 'element' => 'fire', 'element_value' => 5]);
        $this->assertDatabaseHas('backpacks', ['id' => self::FIRE_STONE, 'count' => 2]);
        $this->assertSame(1000000 - ElementInfusionRules::infuseCost(0), $this->user()->money);
        $this->assertSame([100.0], $this->chances);
    }

    public function test_failure_keeps_value_but_spends_stone_and_gold(): void
    {
        DB::table('items')->where('id', self::SWORD)->update(['element' => 'fire', 'element_value' => 145]);

        $result = $this->service(success: false)->infuse($this->user(), Backpack::findOrFail(self::SWORD), Backpack::findOrFail(self::FIRE_STONE));

        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('items', ['id' => self::SWORD, 'element_value' => 145]);
        $this->assertDatabaseHas('backpacks', ['id' => self::FIRE_STONE, 'count' => 2]);
        $this->assertSame(1000000 - ElementInfusionRules::infuseCost(145), $this->user()->money);
        $this->assertSame([40.0], $this->chances);
    }

    public function test_weapon_refuses_other_element_and_full_cap(): void
    {
        DB::table('items')->where('id', self::SWORD)->update(['element' => 'fire', 'element_value' => 40]);
        $other = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::SWORD), Backpack::findOrFail(self::WATER_STONE));
        $this->assertFalse($other['success']);
        $this->assertSame('У оружия уже стихия Огонь. Сбросьте её у кузнеца.', $other['message']);

        DB::table('items')->where('id', self::SWORD)->update(['element_value' => 150]);
        $full = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::SWORD), Backpack::findOrFail(self::FIRE_STONE));
        $this->assertFalse($full['success']);

        $this->assertDatabaseHas('backpacks', ['id' => self::WATER_STONE, 'count' => 3]);
        $this->assertDatabaseHas('backpacks', ['id' => self::FIRE_STONE, 'count' => 3]);
        $this->assertSame(1000000, $this->user()->money);
        $this->assertSame([], $this->chances);
    }

    public function test_armor_mixes_elements_and_chance_uses_total_of_the_piece(): void
    {
        DB::table('item_element_resists')->insert(['item_id' => self::HELMET, 'element' => 'fire', 'value' => 30]);

        $result = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::HELMET), Backpack::findOrFail(self::DARK_STONE));

        $this->assertTrue($result['success'], $result['message']);
        $this->assertDatabaseHas('item_element_resists', ['item_id' => self::HELMET, 'element' => 'dark', 'value' => 5]);
        $this->assertDatabaseHas('item_element_resists', ['item_id' => self::HELMET, 'element' => 'fire', 'value' => 30]);
        $this->assertSame([90.0], $this->chances);
    }

    public function test_ring_cannot_take_element_and_poor_player_is_refused(): void
    {
        $ring = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::RING), Backpack::findOrFail(self::FIRE_STONE));
        $this->assertFalse($ring['success']);
        $this->assertSame('В этот предмет стихию вплавить нельзя.', $ring['message']);

        DB::table('users')->where('id', 1)->update(['money' => 10]);
        $poor = $this->service(success: true)->infuse($this->user(), Backpack::findOrFail(self::SWORD), Backpack::findOrFail(self::FIRE_STONE));
        $this->assertFalse($poor['success']);
        $this->assertDatabaseHas('backpacks', ['id' => self::FIRE_STONE, 'count' => 3]);
    }

    public function test_reset_clears_weapon_and_armor_for_gold(): void
    {
        DB::table('items')->where('id', self::SWORD)->update(['element' => 'fire', 'element_value' => 100]);
        DB::table('item_element_resists')->insert([
            ['item_id' => self::HELMET, 'element' => 'fire', 'value' => 30],
            ['item_id' => self::HELMET, 'element' => 'dark', 'value' => 10],
        ]);

        $sword = $this->service(success: true)->reset($this->user(), Item::findOrFail(self::SWORD));
        $helmet = $this->service(success: true)->reset($this->user(), Item::findOrFail(self::HELMET));

        $this->assertTrue($sword['success']);
        $this->assertTrue($helmet['success']);
        $this->assertDatabaseHas('items', ['id' => self::SWORD, 'element' => null, 'element_value' => 0]);
        $this->assertDatabaseCount('item_element_resists', 0);
        $this->assertSame(1000000 - ElementInfusionRules::resetCost(100) - ElementInfusionRules::resetCost(40), $this->user()->money);
        $this->assertFalse($this->service(success: true)->reset($this->user(), Item::findOrFail(self::SWORD))['success']);
    }

    private function service(bool $success): ElementInfusionService
    {
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('chance')->andReturnUsing(function (float $percent) use ($success): bool {
            $this->chances[] = $percent;

            return $success;
        });

        return new ElementInfusionService($random);
    }

    private function user(): User
    {
        return User::without('player')->findOrFail(1);
    }
}
