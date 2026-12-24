<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\ItemTooltip\BackpackItemTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipDto;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class ItemTooltipBatchLoadingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        (require database_path('migrations/2026_10_31_000001_create_treasure_hunts.php'))->up();

        $this->createTables();
        $this->seedBackpackItems(6);
    }

    public function test_tooltip_relations_are_loaded_in_fixed_size_batches(): void
    {
        $singleItemQueries = $this->collectTooltipsFor([1]);
        $sixItemQueries = $this->collectTooltipsFor([1, 2, 3, 4, 5, 6]);

        $this->assertSame($singleItemQueries, $sixItemQueries);
        // 9-й запрос — настройки отмычек одним запросом (раньше по запросу на каждую отмычку в рюкзаке).
        $this->assertLessThanOrEqual(9, $sixItemQueries);
    }

    public function test_tooltip_contains_remaining_item_uses(): void
    {
        DB::table('share_items')->where('id', 1)->update(['count_use' => 5]);
        DB::table('items')->where('id', 1)->update(['count_use' => 3]);
        DB::table('share_item_use_limits')->insert([
            'share_item_id' => 1,
            'max_uses' => 2,
            'period_seconds' => 86400,
        ]);
        $backpack = Backpack::query()->with('item.itemInfo')->findOrFail(1);

        DB::table('share_item_effects')->insert([
            'share_item_id' => 1,
            'effect_type' => 'restore_lost_exp',
            'value' => 100,
            'value_type' => 'percent',
        ]);

        $collector = Mockery::mock(ItemTooltipCollector::class);
        $collector->shouldReceive('add')
            ->once()
            ->with(Mockery::on(
                fn (ItemTooltipDto $tooltip): bool => $tooltip->toArray()['remainingUses'] === 3
                    && $tooltip->toArray()['specialInfo'] === [[
                        'title' => 'Возврат потерянного при смерти опыта',
                        'value' => '100%',
                    ]]
                    && collect($tooltip->toArray()['stats'])->doesntContain('title', 'Возврат потерянного при смерти опыта')
                    && collect($tooltip->toArray()['stats'])->contains(fn (array $stat): bool => $stat === [
                        'title' => 'Ограничение использования',
                        'value' => '2 раза за 1 день',
                    ]),
            ));

        (new BackpackItemTooltipStrategy([$backpack]))->collect($collector);

        $tooltipScript = file_get_contents(public_path('js/item_tooltip.js'));
        $this->assertStringContainsString('Количество использований', $tooltipScript);
        $this->assertGreaterThan(strpos($tooltipScript, 'a.nosell'), strpos($tooltipScript, 'a.remainingUses'));
    }

    public function test_tooltip_shows_only_open_unoccupied_sockets_alongside_installed_gems(): void
    {
        DB::table('share_items')->whereIn('id', [1, 2, 3, 4])->update(['type' => 'armor']);
        DB::table('share_items')->where('id', 5)->update(['type' => 'gem', 'name' => 'Рубин']);
        DB::table('items')->whereIn('id', [1, 2])->update(['socket_count' => 2]);
        DB::table('items')->where('id', 3)->update(['socket_count' => 1]);
        DB::table('item_gems')->insert([
            ['item_id' => 2, 'socket_index' => 1, 'share_item_id' => 5],
            ['item_id' => 3, 'socket_index' => 0, 'share_item_id' => 5],
        ]);

        $backpacks = Backpack::query()->whereIn('id', [1, 2, 3, 4])->get();
        $tooltips = app(ItemTooltipCollector::class)->collectFrom(new BackpackItemTooltipStrategy($backpacks))->all();
        $emptySockets = static fn (int $id) => collect($tooltips[$id]['gems'])->firstWhere('title', 'Пустые сокеты');

        $this->assertSame('2', $emptySockets(1)['value']);
        $this->assertSame('1', $emptySockets(2)['value']);
        $this->assertContains('Рубин', array_column($tooltips[2]['gems'], 'title'));
        $this->assertSame(['Рубин'], array_column($tooltips[3]['gems'], 'title'));
        $this->assertSame([], $tooltips[4]['gems']);
    }

    /**
     * @param  list<int>  $ids
     */
    private function collectTooltipsFor(array $ids): int
    {
        $backpacks = Backpack::query()
            ->with('item.itemInfo')
            ->whereIn('id', $ids)
            ->get();

        $collector = Mockery::mock(ItemTooltipCollector::class);
        $collector->shouldReceive('add')->times(count($ids));

        DB::flushQueryLog();
        DB::enableQueryLog();

        (new BackpackItemTooltipStrategy($backpacks))->collect($collector);

        return count(DB::getQueryLog());
    }

    private function seedBackpackItems(int $count): void
    {
        for ($id = 1; $id <= $count; $id++) {
            DB::table('share_items')->insert([
                'id' => $id,
                'type' => 'resource',
                'name' => 'Resource '.$id,
                'rarity' => 'common',
                'is_sell' => true,
                'is_weight' => true,
                'price' => 1,
            ]);
            DB::table('items')->insert([
                'id' => $id,
                'share_item_id' => $id,
            ]);
            DB::table('backpacks')->insert([
                'id' => $id,
                'user_id' => 1,
                'item_id' => $id,
                'equipped' => false,
                'count' => 1,
            ]);
        }
    }

    private function createTables(): void
    {
        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('rarity')->default('common');
            $table->boolean('is_sell')->default(true);
            $table->boolean('is_weight')->default(true);
            $table->integer('price')->default(0);
            $table->integer('count_use')->default(0);
            $table->timestamps();
        });
        Schema::create('share_recipes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedBigInteger('kraft_item_id')->nullable();
            $table->timestamps();
        });
        Schema::create('items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedInteger('upgrade_lvl')->default(0);
            $table->unsignedInteger('socket_count')->default(0);
            $table->integer('count_use')->default(0);
            $table->timestamps();
        });
        Schema::create('backpacks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('item_id');
            $table->boolean('equipped')->default(false);
            $table->unsignedInteger('count')->default(1);
            $table->timestamps();
        });
        Schema::create('share_item_stats', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('stat_type');
            $table->integer('value');
            $table->string('value_type');
            $table->timestamps();
        });
        Schema::create('share_item_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('effect_type');
            $table->integer('value');
            $table->string('value_type');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
        });
        Schema::create('share_item_use_limits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id')->unique();
            $table->unsignedSmallInteger('max_uses');
            $table->unsignedInteger('period_seconds');
            $table->timestamps();
        });
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('share_item_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('type');
            $table->string('stat_key')->nullable();
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->unsignedInteger('min_value');
            $table->timestamps();
        });
        Schema::create('share_item_lockpick_configs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id')->unique();
            $table->unsignedTinyInteger('tier')->default(1);
            $table->unsignedTinyInteger('speed_bonus_percent')->default(0);
            $table->unsignedTinyInteger('failure_preserve_chance_percent')->default(0);
            $table->unsignedTinyInteger('trap_avoid_chance_percent')->default(0);
            $table->timestamps();
        });
        Schema::create('item_gems', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('socket_index');
            $table->unsignedBigInteger('share_item_id');
            $table->timestamps();
        });
        Schema::create('item_element_resists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->string('element', 16);
            $table->unsignedSmallInteger('value')->default(0);
            $table->timestamps();
        });
        Schema::create('item_runes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('slot_index');
            $table->unsignedBigInteger('share_item_id');
            $table->text('stats')->nullable();
            $table->text('passive_skill')->nullable();
            $table->unsignedInteger('reroll_count')->default(0);
            $table->timestamps();
        });
    }
}
