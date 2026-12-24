<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Item;

use App\Modules\Item\Application\ItemTooltip\BookSpellInfo;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipStatsBuilder;
use App\Modules\Item\Application\Mappers\ItemInfoPageViewMapper;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkillRequirement;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSkill;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class BookSpellInfoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('type')->default('resource');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('share_item_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('type');
            $table->string('stat_key')->nullable();
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->unsignedInteger('min_value');
        });
        Schema::create('share_item_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('effect_type')->nullable();
            $table->integer('value')->default(0);
            $table->string('value_type')->nullable();
        });
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('magic_skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('type')->default('attack');
            $table->string('target_type')->default('enemy');
            $table->boolean('is_passive')->default(false);
            $table->integer('mana_cost')->default(0);
            $table->integer('cooldown')->default(0);
            $table->integer('level')->default(1);
        });
        Schema::create('magic_skill_books', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedBigInteger('magic_skill_id');
            $table->timestamps();
        });
        Schema::create('magic_skill_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('magic_skill_id');
            $table->string('type');
            $table->string('stat_key')->nullable();
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->unsignedInteger('min_value');
            $table->timestamps();
        });

        DB::table('skills')->insert(['id' => 27, 'name' => 'Колдовство']);
        DB::table('magic_skills')->insert(['id' => 78, 'name' => 'Испепеляющий вихрь']);
        DB::table('magic_skills')->insert(['id' => 79, 'name' => 'Стойкость духа', 'is_passive' => true]);
        DB::table('share_items')->insert([
            ['id' => 1894, 'type' => 'book', 'name' => 'Гримуар: «Испепеляющий вихрь»'],
            ['id' => 1895, 'type' => 'book', 'name' => 'Гримуар: «Стойкость духа»'],
            ['id' => 2000, 'type' => 'resource', 'name' => 'Уголь'],
            ['id' => 2001, 'type' => 'book', 'name' => 'Книга без привязки'],
        ]);
        DB::table('magic_skill_books')->insert([
            ['share_item_id' => 1894, 'magic_skill_id' => 78],
            ['share_item_id' => 1895, 'magic_skill_id' => 79],
        ]);
        $requirement = fn (int $skill, string $type, int $min, ?string $stat = null, ?int $skillId = null): array => [
            'magic_skill_id' => $skill, 'type' => $type, 'stat_key' => $stat, 'skill_id' => $skillId, 'min_value' => $min,
        ];
        DB::table('magic_skill_requirements')->insert([
            $requirement(78, 'skill', 110, skillId: 27),
            $requirement(78, 'stat', 85, 'intelligence'),
            $requirement(78, 'stat', 55, 'wisdom'),
            $requirement(79, 'skill', 0, skillId: 27),
            $requirement(79, 'level', 60),
        ]);
    }

    public function test_book_resolves_its_spell_and_non_books_do_not(): void
    {
        $this->assertSame('Испепеляющий вихрь', (string) BookSpellInfo::skillFor(ShareItem::findOrFail(1894))->name);
        $this->assertNull(BookSpellInfo::skillFor(ShareItem::findOrFail(2000)), 'не книга');
        $this->assertNull(BookSpellInfo::skillFor(ShareItem::findOrFail(2001)), 'книга без привязки к заклинанию');
    }

    public function test_tooltip_shows_the_spell_requirements_and_where_to_learn_it(): void
    {
        $item = ShareItem::findOrFail(1894);

        $requirements = ItemTooltipStatsBuilder::buildRequirements($item);
        $this->assertSame(
            [['Колдовство', 'skill', 110], ['Интеллект', 'stat', 85], ['Мудрость', 'stat', 55]],
            array_map(fn (array $r): array => [$r['title'], $r['type'], $r['min_value']], $requirements),
        );
        $this->assertSame(27, $requirements[0]['skill_id']);
        $this->assertSame('intelligence', $requirements[1]['stat_key']);

        $special = ItemTooltipStatsBuilder::buildSpecialInfo($item);
        $this->assertSame('Изучаемое заклинание', $special[0]['title']);
        $this->assertSame('Испепеляющий вихрь', $special[0]['value']);
        $this->assertSame('Наставник магии', $special[1]['value']);
    }

    public function test_zero_thresholds_are_hidden_and_passive_skill_gets_its_own_label(): void
    {
        $item = ShareItem::findOrFail(1895);

        $titles = array_column(ItemTooltipStatsBuilder::buildRequirements($item), 'title');
        $this->assertSame(['Уровень персонажа'], $titles, '«Колдовство ≥ 0» ничего не требует');
        $this->assertSame('Изучаемый навык', ItemTooltipStatsBuilder::buildSpecialInfo($item)[0]['title']);
    }

    public function test_non_book_items_are_unchanged(): void
    {
        $item = ShareItem::findOrFail(2000);

        $this->assertSame([], ItemTooltipStatsBuilder::buildRequirements($item));
        $this->assertSame([], ItemTooltipStatsBuilder::buildSpecialInfo($item));
    }

    public function test_info_page_marks_unmet_requirements_for_the_viewer(): void
    {
        $mapper = app(ItemInfoPageViewMapper::class);
        $met = new ReflectionMethod($mapper, 'isSpellRequirementMet');
        $requirements = MagicSkillRequirement::query()->where('magic_skill_id', 78)->orderBy('id')->get();

        $viewer = new Player;
        $viewer->forceFill(['lvl' => 70, 'intelligence' => 90, 'wisdom' => 40]);
        $viewer->setRelation('skills', collect([(new PlayerSkill)->forceFill(['skill_id' => 27, 'lvl' => 110])]));

        $this->assertSame(
            [true, true, false],
            $requirements->map(fn (MagicSkillRequirement $r): bool => $met->invoke($mapper, $viewer, $r))->all(),
            'Колдовство 110 — есть, Интеллект 85 — есть, Мудрость 55 — не хватает',
        );
        $this->assertTrue($met->invoke($mapper, null, $requirements[2]), 'гостю ничего не подсвечиваем красным');
    }
}
