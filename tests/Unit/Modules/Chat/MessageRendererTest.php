<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Chat;

use App\Modules\Chat\Application\Services\MessageRenderer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MessageRendererTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        Schema::create('clan_members', fn (Blueprint $table) => $table->unsignedBigInteger('user_id'));
        config(['cache.default' => 'array']);
        Schema::connection('sqlite')->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        DB::connection('sqlite')->table('users')->insert(['id' => 17, 'name' => 'BlooDSikeR']);

        Schema::connection('sqlite')->create('share_items', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->default('resource');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('rarity')->default('common');
            $table->timestamps();
        });
    }

    public function test_map_link_displays_its_name_and_preserves_highlight(): void
    {
        Schema::connection('sqlite')->create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->string('folder')->nullable();
            $table->text('name');
        });
        DB::connection('sqlite')->table('maps')->insert([
            'slug' => '1p0OH76', 'folder' => 'city/main', 'name' => json_encode(['ru' => 'Нейрин', 'uk' => 'Нейрин']),
        ]);
        Schema::connection('sqlite')->create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id');
            $table->text('name');
        });
        DB::connection('sqlite')->table('locations')->insert([
            'id' => 18, 'map_id' => 1, 'name' => json_encode(['ru' => 'Торговая лавка', 'uk' => 'Торгова крамниця']),
        ]);
        app()->setLocale('ru');
        $url = 'https://eternum-rpg.com/map/1p0OH76?highlight_location=18';
        $html = app(MessageRenderer::class)->render($url);
        $this->assertStringContainsString('>Карта «Нейрин» - Торговая лавка (18)</a>', $html);
        $this->assertStringContainsString('href="'.$url.'"', $html);
        $this->assertStringNotContainsString('data-chat-page-title', $html);
        $this->assertStringContainsString('>Карта «Нейрин»</a>', app(MessageRenderer::class)->render(str_replace('=18', '=999', $url)));
        $this->assertStringContainsString('Торговая лавка (18)</a>', app(MessageRenderer::class)->render('https://eternum-rpg.com/map/1p0OH76#18'));
        DB::connection('sqlite')->table('maps')->insert([
            'id' => 2, 'slug' => '1p0OH76', 'folder' => 'city/main', 'name' => 'Другая область',
        ]);
        DB::connection('sqlite')->table('locations')->where('id', 18)->update(['map_id' => 2]);
        Cache::flush();
        $this->assertStringContainsString('>Карта «Другая область» - Торговая лавка (18)</a>', app(MessageRenderer::class)->render($url));
        DB::connection('sqlite')->table('maps')->where('id', 2)->update(['slug' => 'different']);
        Cache::flush();
        $this->assertStringContainsString('>Карта «Другая область» - Торговая лавка (18)</a>', app(MessageRenderer::class)->render($url));
        DB::connection('sqlite')->table('locations')->where('id', 18)->update(['map_id' => 999]);
        Cache::flush();
        $this->assertStringContainsString('>Карта «Нейрин»</a>', app(MessageRenderer::class)->render($url));
    }

    public function test_it_renders_share_item_shortcode(): void
    {
        DB::connection('sqlite')->table('share_items')->insert([
            'id' => 42,
            'type' => 'quest',
            'name' => 'Квестовый ключ',
            'description' => 'Открывает дверь',
            'rarity' => 'uncommon',
        ]);

        $html = app(MessageRenderer::class)->render('Найден [[share_item_42]]', true);

        $this->assertStringContainsString('Квестовый ключ', $html);
        $this->assertStringContainsString('color:#339900', $html);
        $this->assertStringContainsString(route('items.info.share', ['id' => 42]), $html);
        $this->assertStringNotContainsString('[[share_item_42]]', $html);
    }

    public function test_it_marks_unknown_share_item_shortcode(): void
    {
        $html = app(MessageRenderer::class)->render('[[share_item_999]]', true);

        $this->assertStringContainsString('[???]', $html);
        $this->assertStringContainsString('Предмет не найден', $html);
    }

    public function test_mention_recipient_is_clickable_and_preserves_space_and_text(): void
    {
        $html = app(MessageRenderer::class)->render('to[BlooDSikeR] хай');
        $this->assertStringContainsString('<span class="chat-to">» <a', $html);
        $this->assertStringContainsString('data-name="BlooDSikeR"', $html);
        $this->assertStringContainsString('chatPlayerClick(Number(this.dataset.uid || 0), this.dataset.name); return false;', $html);
        $this->assertStringContainsString('class="chat-to-recipient n player-link" data-uid="17"', $html);
        $this->assertStringContainsString('>BlooDSikeR</a> <a', $html);
        $this->assertStringContainsString('chatOpenUserInfo(17)', $html);
        $this->assertStringContainsString('</a></span> хай', $html);
    }

    public function test_mention_nickname_is_escaped_in_text_and_attribute(): void
    {
        $html = app(MessageRenderer::class)->render('to[O\'Brian"<x>] Привет');
        $this->assertStringContainsString('data-name="O&#039;Brian&quot;&lt;x&gt;"', $html);
        $this->assertStringNotContainsString('<x>', $html);
    }
}
