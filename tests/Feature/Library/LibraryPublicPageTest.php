<?php

declare(strict_types=1);

namespace Tests\Feature\Library;

use App\Http\Middleware\AdminMiddleware;
use App\Modules\Clan\Domain\Models\ClanSkillDefinition;
use App\Modules\Library\Domain\Enums\LibraryCategoryContentType;
use App\Modules\Library\Infrastructure\Persistence\Models\LibraryArticle;
use App\Modules\Library\Infrastructure\Persistence\Models\LibraryCategory;
use App\Modules\Library\Presentation\Services\LibraryUrls;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Player\Infrastructure\Persistence\Models\InjuryType;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItem;
use Database\Seeders\LibraryClanBossesSeeder;
use Database\Seeders\LibraryEquipmentSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesCatalogFixture;
use Tests\TestCase;

class LibraryPublicPageTest extends TestCase
{
    use CreatesCatalogFixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createCatalogTables();
        Schema::create('structures', fn (Blueprint $table) => $table->id());
        Schema::create('magic_skills', function (Blueprint $table): void {
            $table->id();
            $table->string('image')->nullable();
        });
        Schema::create('effects', fn (Blueprint $table) => $table->id());
        foreach ([
            '2025_01_06_161755_create_npc_table.php',
            '2026_03_17_000002_create_clan_skill_definitions_table.php',
            '2026_03_22_000001_create_reputation_tables.php',
            '2026_03_29_000004_create_share_item_stats_table.php',
            '2026_03_30_000004_create_share_item_requirements_table.php',
            '2026_01_17_135621_create_share_item_effects_table.php',
            '2026_09_07_000001_create_player_injuries_table.php',
            '2026_09_07_000002_create_injury_types_and_link_player_injuries.php',
            '2026_09_10_000005_create_library_tables.php',
            '2026_09_19_000001_add_content_type_to_library_categories_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('library_articles', function (Blueprint $table): void {
            $table->string('title_legacy')->nullable();
            $table->text('excerpt_legacy')->nullable();
            $table->longText('content_legacy')->nullable();
        });
        foreach (['share_item_lockpick_configs', 'share_item_use_limits'] as $relation) {
            Schema::create($relation, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('share_item_id');
            });
        }
        Schema::create('shop_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('structure_id');
            $table->unsignedBigInteger('share_item_id');
        });
        $map = Map::query()->create(['name' => 'Тестовая карта', 'slug' => 'test-map', 'folder' => 'city/main']);
        Location::query()->forceCreate(['name' => 'Тестовая площадь', 'map_id' => $map->id]);
    }

    public function test_clan_boss_article_is_published_in_the_clan_category_in_both_languages(): void
    {
        LibraryCategory::query()->create(['name' => 'Клан', 'slug' => 'klan']);
        $this->seed(LibraryClanBossesSeeder::class);

        $article = LibraryArticle::query()->where('slug', 'klanovye-bossy')->firstOrFail();

        $this->assertSame('Клан', $article->category->name);
        $this->assertSame('Клановые боссы', $article->getTranslation('title', 'ru'));
        $this->assertSame('Кланові боси', $article->getTranslation('title', 'uk'));
        $this->assertStringContainsString('10 ударов', $article->getTranslation('content', 'ru'));
        $this->assertStringContainsString('4 години', $article->getTranslation('content', 'uk'));

        $this->get(app(LibraryUrls::class)->article(slug: 'klanovye-bossy', parameters: ['category' => 'klan']))
            ->assertOk()
            ->assertSee('Клановые боссы')
            ->assertSee('Каменного Стража')
            ->assertSee('10 ударов');
    }

    public function test_equipment_seeder_creates_tier_articles_with_item_cards(): void
    {
        $this->createCatalogItem('Нагрудник «Мамонт»', ShareItemType::ARMOR);
        $this->seed(LibraryEquipmentSeeder::class);

        $category = LibraryCategory::query()->where('slug', 'snariazhenie')->firstOrFail();

        $this->assertSame('Снаряжение', $category->name);
        $this->assertSame(3, $category->articles()->count());

        $response = $this->get(app(LibraryUrls::class)->article(slug: 'snariazhenie-tir-2', parameters: [
            'category' => $category->slug,
        ]))
            ->assertOk()
            ->assertSee('Комплект «Мамонт»')
            ->assertSee('Сумеречный комплект')
            ->assertSee('Комплект «Палач»')
            ->assertSee('Комплект «Иней»')
            ->assertSee('Комплект «Всполох»')
            ->assertSee('library-equipment-set__items', false)
            ->assertSee('onmouseover="showItemInfo(this,event,2)"', false)
            ->assertDontSee('[[item:', false);

        $this->assertGreaterThanOrEqual(
            5,
            substr_count($response->getContent(), 'library-game-frame library-equipment-set'),
        );
    }

    public function test_admin_can_choose_dynamic_monster_catalog_for_category(): void
    {
        $this->withoutMiddleware(AdminMiddleware::class);
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->post(route('admin.library.categories.store'), [
            'name' => 'Автоматический бестиарий',
            'slug' => 'admin-dynamic-bestiary-test',
            'description' => 'Монстры из игровой базы.',
            'content_type' => LibraryCategoryContentType::MONSTERS->value,
            'sort_order' => 10,
            'is_active' => '1',
        ])->assertRedirect(route('admin.library.categories.index'));

        $this->assertDatabaseHas('library_categories', [
            'slug' => 'admin-dynamic-bestiary-test',
            'content_type' => LibraryCategoryContentType::MONSTERS->value,
        ]);
    }

    public function test_monster_category_renders_dynamic_bestiary_without_articles(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Бестиарий',
            'slug' => 'dynamic-bestiary-test',
            'content_type' => LibraryCategoryContentType::MONSTERS,
            'is_active' => true,
        ]);
        $location = Location::query()->with('map')->firstOrFail();
        $regular = Monster::query()->create([
            'name' => ['ru' => 'Библиотечный волк'],
            'lvl' => 12,
            'hp' => 350,
            'armor' => 15,
            'dodge' => 7,
            'critical' => 4,
            'min_dmg' => 20,
            'max_dmg' => 28,
            'aggression' => 0,
            'is_boss' => false,
        ]);
        $boss = Monster::query()->create([
            'name' => ['ru' => 'Библиотечный вожак'],
            'lvl' => 18,
            'hp' => 1200,
            'armor' => 35,
            'dodge' => 8,
            'critical' => 9,
            'min_dmg' => 45,
            'max_dmg' => 60,
            'aggression' => 0,
            'is_boss' => true,
        ]);
        $regular->locations()->attach($location->id);
        $boss->locations()->attach($location->id);

        $this->get(app(LibraryUrls::class)->index(parameters: [
            'category' => $category->slug,
            'q' => 'блиотечный',
            'location_id' => $location->id,
        ]))
            ->assertOk()
            ->assertSee('library-bestiary-grid', false)
            ->assertSee('library_bestiary.css', false)
            ->assertSee('Библиотечный волк')
            ->assertSee('Библиотечный вожак')
            ->assertSee($location->map->name)
            ->assertSee('Номер локации')
            ->assertSee('name="location_id"', false)
            ->assertDontSee('Все локации')
            ->assertSee('data-library-info-popup', false)
            ->assertSee(route('info.monster.catalog', ['id' => $boss->id]), false);

        $this->get(app(LibraryUrls::class)->index(parameters: [
            'category' => $category->slug,
            'q' => 'блиотечный',
            'boss' => '1',
        ]))
            ->assertOk()
            ->assertSee('Библиотечный вожак')
            ->assertDontSee('Библиотечный волк');
    }

    public function test_map_category_renders_current_game_map_tree(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Карта мира',
            'slug' => 'dynamic-map-tree-test',
            'content_type' => LibraryCategoryContentType::MAPS,
            'is_active' => true,
        ]);
        $map = Map::query()->whereNotNull('slug')->whereHas('locations')->firstOrFail();
        LibraryCategory::query()->create([
            'name' => 'Бестиарий',
            'slug' => 'bestiary',
            'content_type' => LibraryCategoryContentType::MONSTERS,
        ]);
        $location = Location::query()->where('map_id', $map->id)->firstOrFail();

        $this->get(app(LibraryUrls::class)->index(parameters: ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('library-map-tree', false)
            ->assertSee('library_maps.css', false)
            ->assertSee('Карты мира')
            ->assertSee($map->name)
            ->assertSee(route('map.public', ['slug' => $map->slug]), false)
            ->assertSee('map_id='.$map->id, false)
            ->assertSee('Монстры карты')
            ->assertSee('name="location_id"', false);

        $this->get(app(LibraryUrls::class)->index(parameters: [
            'category' => $category->slug,
            'location_id' => $location->id,
        ]))
            ->assertOk()
            ->assertSee('['.$location->id.'] '.$location->name)
            ->assertSee('Карта: '.$map->name)
            ->assertSee(route('map.public', [
                'slug' => $map->slug,
                'highlight_location' => $location->id,
            ]), false)
            ->assertSee('Показать на карте');

        $this->get(route('map.public', [
            'slug' => $map->slug,
            'highlight_location' => $location->id,
        ]))
            ->assertOk()
            ->assertSee('map-search-highlight', false)
            ->assertSee("get('highlight_location')", false);

        $missingLocationId = (int) Location::query()->max('id') + 1000;

        $this->get(app(LibraryUrls::class)->index(parameters: [
            'category' => $category->slug,
            'location_id' => $missingLocationId,
        ]))
            ->assertOk()
            ->assertSee('Локация с номером '.$missingLocationId.' не найдена.');
    }

    public function test_library_index_shows_only_published_articles(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Бестиарий',
            'slug' => 'bestiary-test',
            'is_active' => true,
        ]);

        $article = LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Лесной паук',
            'slug' => 'forest-spider-test',
            'content' => '<p>Описание монстра</p>',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Пещерная крыса',
            'slug' => 'cave-rat-test',
            'content' => '<p>Описание крысы</p>',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
            'sort_order' => 10,
        ]);

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Скрытый черновик',
            'slug' => 'hidden-draft-test',
            'content' => '<p>Черновик</p>',
            'status' => LibraryArticle::STATUS_DRAFT,
        ]);

        $this->get(app(LibraryUrls::class)->index(parameters: ['category' => $category->slug]))
            ->assertRedirect(app(LibraryUrls::class)->article(slug: $article->slug, parameters: ['category' => $category->slug]));

        $this->get(app(LibraryUrls::class)->article(slug: $article->slug))
            ->assertOk()
            ->assertSee('Лесной паук')
            ->assertSee('Пещерная крыса')
            ->assertSee('library-header-select', false)
            ->assertSee('default-select', false)
            ->assertSee('library-article-options', false)
            ->assertSee('Материалы раздела')
            ->assertDontSee('Скрытый черновик');
    }

    public function test_published_article_is_available_by_slug_and_draft_is_not(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Профессии',
            'slug' => 'professions-test',
            'is_active' => true,
        ]);

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Рыбак',
            'slug' => 'fisher-test',
            'content' => '<p>Описание профессии</p>',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Черновик',
            'slug' => 'draft-test',
            'content' => '<p>Скрытый текст</p>',
            'status' => LibraryArticle::STATUS_DRAFT,
        ]);

        $this->get(app(LibraryUrls::class)->article(slug: 'fisher-test'))
            ->assertOk()
            ->assertSee('Описание профессии', false);

        $this->get(app(LibraryUrls::class)->article(slug: 'draft-test'))->assertNotFound();
    }

    public function test_article_renders_game_entity_shortcode_as_a_card(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Репутации',
            'slug' => 'reputations-shortcode-test',
            'is_active' => true,
        ]);
        $reputation = Reputation::query()->create([
            'name' => 'Стражи старого города',
            'description' => 'Защитники городских ворот.',
        ]);
        $npc = Npc::query()->create([
            'name' => 'Хранитель библиотеки',
            'description' => 'Знает все древние легенды.',
        ]);
        $monster = Monster::query()->create([
            'name' => 'Книжный червь',
            'lvl' => 5,
            'hp' => 100,
            'armor' => 10,
            'dodge' => 5,
            'critical' => 3,
            'min_dmg' => 7,
            'max_dmg' => 12,
            'aggression' => 0,
        ]);
        $map = Map::query()->whereNotNull('slug')->firstOrFail();
        $location = Location::query()->where('map_id', $map->id)->firstOrFail();

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Городская стража',
            'slug' => 'city-guards-shortcode-test',
            'content' => "<p>Описание:</p>[[reputation:{$reputation->id}]][[npc:{$npc->id}]][[monster:{$monster->id}; display:block]][[map:{$map->id}; display:inline]][[location:{$location->id}; display:inline]]",
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get(app(LibraryUrls::class)->article(slug: 'city-guards-shortcode-test'))
            ->assertOk()
            ->assertSee('library-entity-card--reputation', false)
            ->assertSee('library-entity-card--npc', false)
            ->assertSee('.library-entity-card--npc .library-entity-card__image', false)
            ->assertSee('width: 200px', false)
            ->assertSee('height: 200px', false)
            ->assertSee('library-entity-card--monster', false)
            ->assertSee('library-entity-line--map', false)
            ->assertSee('library-entity-line--location', false)
            ->assertSee('data-library-info-popup', false)
            ->assertSee(route('info.monster.catalog', ['id' => $monster->id]), false)
            ->assertSee(route('map.public', ['slug' => $map->slug]), false)
            ->assertSee(route('map.public', [
                'slug' => $map->slug,
                'highlight_location' => $location->id,
            ]), false)
            ->assertSee('Стражи старого города')
            ->assertDontSee("[[map:{$map->id}; display:inline]]", false)
            ->assertDontSee("[[reputation:{$reputation->id}]]", false);
    }

    public function test_article_renders_item_shortcode_with_tooltip_data(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Предметы',
            'slug' => 'items-shortcode-test',
            'is_active' => true,
        ]);
        $item = $this->createCatalogItem('Предмет для подсказки', ShareItemType::RESOURCE);

        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Тестовый предмет',
            'slug' => 'item-shortcode-tooltip-test',
            'content' => "<p>[[item:{$item->id}]] [[item:{$item->id}; count:2]]</p>",
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $this->get(app(LibraryUrls::class)->article(slug: 'item-shortcode-tooltip-test'))
            ->assertOk()
            ->assertSee('data-id="'.$item->id.'"', false)
            ->assertSee('onmouseover="showItemInfo(this,event,2)"', false)
            ->assertSee('window.itemTooltip', false)
            ->assertDontSee('art_alt["AA_news_', false)
            ->assertSee('<span class="news-shortcode-item__image"', false)
            ->assertSee(asset('main/images/user-reward-frame.png'), false)
            ->assertSee('background-size:72px 71px,60px 60px', false)
            ->assertSee('<span class="artifact-slot-qnt"', false)
            ->assertDontSee('<table width="60"', false)
            ->assertSee('js/item_tooltip.js', false)
            ->assertSee("onclick=\"window.open(this.href, '', 'width=730,height=700", false)
            ->assertSee("window.open(link.href, '', infoWindowOptions)", false);
    }

    public function test_library_editor_can_insert_game_frame(): void
    {
        $this->withoutMiddleware(AdminMiddleware::class);

        $this->get(route('admin.library.articles.create'))
            ->assertOk()
            ->assertSee('library-game-frame-insert', false)
            ->assertSee('Игровая рамка')
            ->assertSee('library-game-frame-title-insert', false)
            ->assertSee('Рамка с заголовком')
            ->assertDontSee('var tableSize', false)
            ->assertSee('<table class="library-game-frame"', false)
            ->assertSee('class="library-game-frame__title"', false)
            ->assertSee('Заголовок блока')
            ->assertSee('/img/bg/info/tbl-usi_label-left.gif', false)
            ->assertSee('/img/bg/info/tbl-usi_label-right.gif', false)
            ->assertSee('class="tbl-shp-sml lt"', false)
            ->assertSee('Текст блока')
            ->assertSee('css/library_game_frame.css', false);
    }

    public function test_article_loads_game_frame_styles(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Игровые блоки',
            'slug' => 'game-frames-test',
            'is_active' => true,
        ]);
        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Статья с игровой рамкой',
            'slug' => 'game-frame-test',
            'content' => '<table class="library-game-frame"><tbody><tr><td class="tbl-usi_bg"><div class="structures">Содержимое рамки</div></td></tr></tbody></table>',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $manifestPath = public_path('build/legacy/legacy-manifest.json');
        $manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];
        $bundle = $manifest['library']['file'] ?? null;
        $frameStylesheet = $bundle !== null && is_file(public_path($bundle))
            ? $bundle
            : 'css/library_game_frame.css';

        $this->get(app(LibraryUrls::class)->article(slug: 'game-frame-test'))
            ->assertOk()
            ->assertSee($frameStylesheet, false)
            ->assertSee('class="library-game-frame"', false)
            ->assertSee('Содержимое рамки');

        $this->assertStringContainsString(
            '/img/bg/info/tbl-usi_label-center.gif',
            file_get_contents(public_path('css/library_game_frame.css'))
        );
    }

    public function test_article_renders_current_injury_catalog_with_all_icons(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Травмы',
            'slug' => 'injuries-shortcode-test',
            'is_active' => true,
        ]);
        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Система травм',
            'slug' => 'injury-catalog-shortcode-test',
            'content' => '[[injury_catalog]]',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $injuries = InjuryType::query()
            ->where('is_active', true)
            ->where('drop_weight', '>', 0)
            ->get();

        $this->assertNotEmpty($injuries);

        $response = $this->get(app(LibraryUrls::class)->article(slug: 'injury-catalog-shortcode-test'))
            ->assertOk()
            ->assertSee('library-injury-catalog', false)
            ->assertSee('Часть тела')
            ->assertSee('Лёгкая')
            ->assertSee('Средняя')
            ->assertSee('Тяжёлая')
            ->assertDontSee('[[injury_catalog]]', false);

        foreach ($injuries as $injury) {
            $response->assertSee($injury->name);

            if ($injury->image) {
                $response->assertSee($injury->image, false);
            }
        }

        $this->assertSame(
            $injuries->count(),
            substr_count($response->getContent(), 'class="library-injury-catalog__entry '),
        );
    }

    public function test_article_renders_current_artifact_catalog_with_item_tooltips(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Артефакты',
            'slug' => 'artifacts-shortcode-test',
            'is_active' => true,
        ]);
        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Артефакты и талисманы',
            'slug' => 'artifact-catalog-shortcode-test',
            'content' => '[[artifact_catalog]]',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $this->createCatalogItem('Игровой талисман', ShareItemType::ARTIFACT);
        $premium = $this->createCatalogItem('Премиум-талисман', ShareItemType::ARTIFACT);
        DB::table('shop_items')->insert([
            'structure_id' => 10,
            'share_item_id' => $premium->id,
        ]);
        $artifacts = ShareItem::query()
            ->where('type', ShareItemType::ARTIFACT->value)
            ->where('is_active', true)
            ->get();
        $premiumArtifactIds = ShopItem::query()
            ->where('structure_id', 10)
            ->whereIn('share_item_id', $artifacts->modelKeys())
            ->pluck('share_item_id');

        $this->assertNotEmpty($artifacts);
        $this->assertNotEmpty($premiumArtifactIds);
        $this->assertGreaterThan($premiumArtifactIds->count(), $artifacts->count());

        $response = $this->get(app(LibraryUrls::class)->article(slug: 'artifact-catalog-shortcode-test'))
            ->assertOk()
            ->assertSee('library-artifact-catalog', false)
            ->assertSee('library-artifact-catalog-group--game', false)
            ->assertSee('library-artifact-catalog-group--premium', false)
            ->assertSee('Игровые артефакты')
            ->assertSee('Премиум-артефакты')
            ->assertSee(asset('main/images/user-reward-frame.png'), false)
            ->assertSee('onmouseover="showItemInfo(this,event,2)"', false)
            ->assertSee('window.itemTooltip', false)
            ->assertDontSee('[[artifact_catalog]]', false);

        foreach ($artifacts as $artifact) {
            $response
                ->assertSee($artifact->name)
                ->assertSee('data-id="'.$artifact->id.'"', false);
        }

        preg_match('/library-artifact-catalog-group--game.*?<\/section>/s', $response->getContent(), $gameGroup);
        preg_match('/library-artifact-catalog-group--premium.*?<\/section>/s', $response->getContent(), $premiumGroup);

        $this->assertSame(
            $artifacts->count() - $premiumArtifactIds->count(),
            substr_count($gameGroup[0] ?? '', 'class="library-artifact-catalog__entry"'),
        );
        $this->assertSame(
            $premiumArtifactIds->count(),
            substr_count($premiumGroup[0] ?? '', 'class="library-artifact-catalog__entry"'),
        );

        $this->assertSame(
            $artifacts->count(),
            substr_count($response->getContent(), 'class="library-artifact-catalog__entry"'),
        );
    }

    public function test_article_renders_current_clan_skill_catalog(): void
    {
        $category = LibraryCategory::query()->create([
            'name' => 'Кланы',
            'slug' => 'clan-skills-shortcode-test',
            'is_active' => true,
        ]);
        LibraryArticle::query()->create([
            'category_id' => $category->id,
            'title' => 'Клановые навыки',
            'slug' => 'clan-skills-catalog-shortcode-test',
            'content' => '[[clan_skill_catalog]]',
            'status' => LibraryArticle::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
        $skill = ClanSkillDefinition::query()->create(['name' => 'Клановый навык', 'slug' => 'test-clan-skill']);
        $magicSkillId = DB::table('magic_skills')->insertGetId(['image' => 'skills/clan-test.png']);
        $skill->levels()->create(['level' => 1, 'magic_skill_id' => $magicSkillId]);
        $skills = ClanSkillDefinition::query()->with('levels.magicSkill')->get();

        $this->assertNotEmpty($skills);

        $response = $this->get(app(LibraryUrls::class)->article(slug: 'clan-skills-catalog-shortcode-test'))
            ->assertOk()
            ->assertSee('library-clan-skills', false)
            ->assertSee('Ур. 1')
            ->assertDontSee('[[clan_skill_catalog]]', false);

        foreach ($skills as $skill) {
            $response->assertSee($skill->name);

            $firstLevelIcon = $skill->levels->firstWhere('level', 1)?->magicSkill?->image;
            if ($firstLevelIcon) {
                $response->assertSee($firstLevelIcon, false);
            }
        }

        $this->assertSame(
            $skills->count(),
            substr_count($response->getContent(), 'class="library-clan-skills__icon"'),
        );
    }

    private function createCatalogItem(string $name, ShareItemType $type): ShareItem
    {
        return ShareItem::query()->create([
            'name' => $name,
            'type' => $type,
            'image' => 'items/catalog-test.png',
        ]);
    }
}
