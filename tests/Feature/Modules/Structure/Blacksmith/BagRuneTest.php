<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Structure\Blacksmith;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemRune;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Structure\Blacksmith\Domain\Services\RuneService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BagRuneTest extends TestCase
{
    private const BAG = 1;

    private const SWORD = 2;

    private const BAG_RUNE = 3;

    private const BATTLE_RUNE = 4;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->integer('money')->default(1000000);
            $table->integer('bag_count')->default(25);
            $table->timestamps();
        });
        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->json('name');
            $table->string('type');
            $table->string('rune_rarity', 20)->nullable();
            $table->json('rune_stat_pool')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_18_100000_add_rune_target_to_share_items.php'))->up();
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
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->integer('rune_slot_count')->default(0);
            $table->timestamps();
        });
        Schema::create('backpacks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('item_id');
            $table->integer('count')->default(1);
            $table->integer('equipped')->default(0);
            $table->timestamps();
        });
        Schema::create('item_runes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedTinyInteger('slot_index');
            $table->unsignedBigInteger('share_item_id');
            $table->json('stats');
            $table->json('passive_skill')->nullable();
            $table->unsignedSmallInteger('reroll_count')->default(0);
            $table->timestamps();
        });

        DB::table('users')->insert(['id' => 1, 'name' => 'Hero']);
        DB::table('share_items')->insert([
            ['id' => self::BAG, 'name' => json_encode(['ru' => 'Сумка']), 'type' => 'bag', 'rune_rarity' => null, 'rune_target' => 'equipment'],
            ['id' => self::SWORD, 'name' => json_encode(['ru' => 'Меч']), 'type' => 'weapon', 'rune_rarity' => null, 'rune_target' => 'equipment'],
            ['id' => self::BAG_RUNE, 'name' => json_encode(['ru' => 'Руна вместимости III']), 'type' => 'rune', 'rune_rarity' => 'rare', 'rune_target' => 'bag'],
            ['id' => self::BATTLE_RUNE, 'name' => json_encode(['ru' => 'Руна прозрения']), 'type' => 'rune', 'rune_rarity' => 'rare', 'rune_target' => 'equipment'],
        ]);
        DB::table('share_item_stats')->insert(['share_item_id' => self::BAG, 'stat_type' => 'bag_slot', 'value' => 10]);
        foreach ([1 => self::BAG, 2 => self::SWORD, 3 => self::BAG_RUNE, 4 => self::BATTLE_RUNE] as $itemId => $shareItemId) {
            DB::table('items')->insert(['id' => $itemId, 'share_item_id' => $shareItemId, 'rune_slot_count' => $itemId <= 2 ? 1 : 0]);
            DB::table('backpacks')->insert(['id' => $itemId, 'user_id' => 1, 'item_id' => $itemId, 'count' => 2]);
        }
    }

    public function test_bag_rune_gives_fixed_backpack_slots_by_rarity(): void
    {
        $result = $this->service()->imbue($this->user(), Item::findOrFail(1), Backpack::findOrFail(3), 0, riskMode: true);

        $this->assertTrue($result['success'], $result['message']);
        $rune = ItemRune::query()->where('item_id', 1)->firstOrFail();
        $this->assertSame([['type' => 'bag_slot', 'value' => 3, 'is_percent' => false, 'locked' => false]], $rune->stats);
        $this->assertNull($rune->passive_skill);
        $this->assertDatabaseHas('backpacks', ['id' => 3, 'count' => 1]);
    }

    public function test_rune_only_fits_its_target(): void
    {
        $intoSword = $this->service()->imbue($this->user(), Item::findOrFail(2), Backpack::findOrFail(3), 0, riskMode: false);
        $intoBag = $this->service()->imbue($this->user(), Item::findOrFail(1), Backpack::findOrFail(4), 0, riskMode: false);

        $this->assertFalse($intoSword['success']);
        $this->assertFalse($intoBag['success']);
        $this->assertSame('Эта руна не подходит для этого предмета.', $intoSword['message']);
        $this->assertDatabaseCount('item_runes', 0);
    }

    public function test_rune_slot_limit_depends_on_item_type(): void
    {
        $this->assertSame(1, RuneService::maxSlotsFor(Item::findOrFail(1)->itemInfo->type));
        $this->assertSame(3, RuneService::maxSlotsFor(Item::findOrFail(2)->itemInfo->type));
        $this->assertContains('bag', RuneService::imbueableTypes());
        $this->assertNotContains('armor', RuneService::imbueableTypes());

        DB::table('share_items')->insert(['id' => 5, 'name' => json_encode(['ru' => 'Ключ']), 'type' => 'rune_key']);
        DB::table('items')->insert(['id' => 5, 'share_item_id' => 5]);
        DB::table('backpacks')->insert(['id' => 5, 'user_id' => 1, 'item_id' => 5, 'count' => 5]);

        $this->assertFalse($this->service()->openSlot(Item::findOrFail(1), Backpack::findOrFail(5))['success']);
        $this->assertTrue($this->service()->openSlot(Item::findOrFail(2), Backpack::findOrFail(5))['success']);
    }

    public function test_bag_rune_cannot_be_rerolled(): void
    {
        $this->service()->imbue($this->user(), Item::findOrFail(1), Backpack::findOrFail(3), 0, riskMode: false);

        $result = $this->service()->reroll($this->user(), Item::findOrFail(1), 0);

        $this->assertFalse($result['success']);
        $this->assertDatabaseHas('users', ['id' => 1, 'money' => 1000000]);
    }

    public function test_bag_rune_adds_backpack_capacity_of_equipped_bag(): void
    {
        $user = $this->user();
        $this->assertSame(25 + 10, $this->bagCount($user));

        $this->service()->imbue($user, Item::findOrFail(1), Backpack::findOrFail(3), 0, riskMode: false);

        $this->assertSame(25 + 10 + 3, $this->bagCount($user));
    }

    private function bagCount(User $user): int
    {
        $equip = new PlayerEquipment;
        $equip->setRelation('bagFirstSlot', Item::with('itemInfo.stats', 'runes')->findOrFail(1));
        $equip->setRelation('bagSecondSlot', null);
        $player = new Player;
        $player->setRelation('playerEquip', $equip);
        $user->setRelation('player', $player);

        return $user->getBagCount();
    }

    private function service(): RuneService
    {
        return app(RuneService::class);
    }

    private function user(): User
    {
        return User::without('player')->findOrFail(1);
    }
}
