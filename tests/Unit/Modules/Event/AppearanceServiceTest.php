<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Event;

use App\Modules\Chat\Application\Services\ChatMessageTranslator;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Chat\Domain\Models\ChatMessage;
use App\Modules\Event\Application\Appearances\AppearanceAnnouncement;
use App\Modules\Event\Application\Appearances\AppearanceConfiguration;
use App\Modules\Event\Application\Appearances\AppearanceService;
use App\Modules\Event\Application\Appearances\AppearanceTexts;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceEvent;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

final class AppearanceServiceTest extends TestCase
{
    private AppearanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.appearance_test', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]);
        config()->set('database.default', 'appearance_test');
        DB::purge('appearance_test');
        (require database_path('migrations/2026_10_10_000000_create_user_profiles_table.php'))->up();
        self::assertSame(':memory:', DB::connection()->getDatabaseName());
        self::assertSame('sqlite', DB::connection()->getDriverName());
        foreach (['maps', 'locations', 'monsters', 'users'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name): void {
                $t->id();
                $t->text('name');
                if ($name === 'locations') {
                    $t->integer('map_id');
                    $t->integer('dungeon_id')->nullable();
                    $t->boolean('is_locked')->default(false);
                }
                if ($name === 'monsters') {
                    $t->integer('hp');
                }
            });
        }
        Schema::create('item_on_locations', function (Blueprint $t): void {
            $t->id();
            $t->integer('item_id');
            $t->integer('location_id')->nullable();
            $t->integer('count')->default(1);
            $t->string('interaction_type')->default('pickup');
            $t->timestamps();
        });
        Schema::create('monster_on_locations', function (Blueprint $t): void {
            $t->id();
            foreach (['monster_id', 'location_id', 'hp_now', 'hp_max', 'active', 'is_drop_money', 'current_phase'] as $column) {
                $t->integer($column)->default(0);
            } $t->timestamps();
        });
        Schema::create('players', function (Blueprint $t): void {
            $t->id();
            $t->integer('lvl');
        });
        Schema::create('clans', function (Blueprint $t): void {
            $t->unsignedSmallInteger('warehouse_level')->default(1);
            $t->id();
            $t->string('icon')->nullable();
        });
        Schema::create('clan_members', function (Blueprint $t): void {
            $t->id();
            $t->integer('user_id');
            $t->integer('clan_id');
        });
        Schema::create('share_items', function (Blueprint $t): void {
            $t->string('element', 16)->nullable();
            $t->id();
            $t->text('name');
            $t->string('rarity')->default('uncommon');
            $t->boolean('is_stackable')->default(true);
        });
        Schema::create('items', function (Blueprint $t): void {
            $t->string('element', 16)->nullable();
            $t->unsignedSmallInteger('element_value')->default(0);
            $t->id();
            $t->integer('share_item_id');
            foreach (['upgrade_lvl', 'upgrade_pity', 'upgrade_fail_streak', 'socket_count', 'rune_slot_count', 'additional_attack', 'count_use', 'is_open', 'quiver_arrow_count'] as $column) {
                $t->integer($column)->default(0);
            }
            $t->timestamps();
        });
        Schema::create('backpacks', function (Blueprint $t): void {
            $t->id();
            $t->integer('item_id');
        });
        Schema::create('battles', function (Blueprint $t): void {
            $t->id();
            $t->integer('status');
        });
        Schema::create('battle_details', function (Blueprint $t): void {
            $t->id();
            $t->integer('battle_id');
            $t->integer('location_monster_id');
            $t->integer('status');
        });
        Schema::create('battle_monster_damage', function (Blueprint $t): void {
            $t->id();
            $t->integer('battle_id');
            $t->integer('location_monster_id');
            $t->integer('user_id');
            $t->integer('damage');
        });
        (require base_path('database/migrations/2026_12_03_120000_create_appearance_events.php'))->up();
        (require base_path('database/migrations/2026_12_03_140000_normalize_appearance_event_content.php'))->up();
        (require base_path('database/migrations/2026_12_03_160000_add_appearance_auto_start.php'))->up();
        (require database_path('migrations/2026_12_22_120000_add_quantity_max_to_appearance_pool_entries.php'))->up();
        (require database_path('migrations/2026_12_09_150000_add_mute_defeat_announcement_to_monsters.php'))->up();
        $chat = Mockery::mock(ChatService::class);
        $chat->shouldReceive('sendSystem')->andReturn(new ChatMessage);
        $this->app->instance(ChatService::class, $chat);
        $this->service = app(AppearanceService::class);
        DB::table('maps')->insert(['id' => 1, 'name' => json_encode(['ru' => 'Нейрин', 'uk' => 'Нейрін'])]);
        DB::table('locations')->insert([['id' => 10, 'name' => 'SECRET LOCATION', 'map_id' => 1, 'dungeon_id' => null, 'is_locked' => false], ['id' => 11, 'name' => 'LOCKED', 'map_id' => 1, 'dungeon_id' => null, 'is_locked' => true]]);
        DB::table('share_items')->insert(['id' => 7, 'name' => json_encode(['ru' => 'Дар', 'uk' => 'Дар'])]);
        DB::table('monsters')->insert(['id' => 7, 'name' => json_encode(['ru' => 'Страж', 'uk' => 'Вартовий']), 'hp' => 6000]);
    }

    private function launch(string $type = 'monster'): AppearanceRun
    {
        $event = AppearanceEvent::create(['name' => 'Разлом', 'type' => $type, 'map_ids' => [1], 'duration_minutes' => 1,
        ]);
        $column = $type === 'item' ? 'share_item_id' : 'monster_id';
        $event->poolEntries()->create([$column => 999, 'weight' => 0, 'quantity' => 1]);
        $event->poolEntries()->create([$column => 7, 'weight' => 1, 'quantity' => 1]);
        foreach (AppearanceTexts::defaults($type) as $phase => $variants) {
            foreach ($variants as $text) {
                $event->messageVariants()->create(['phase' => $phase, 'text' => $text]);
            }
        }

        return Model::withoutEvents(fn () => $this->service->start($event->id));
    }

    public function test_completion_plans_one_random_delay_within_range_and_does_not_recalculate_it(): void
    {
        $this->travelTo(now()->startOfSecond());
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 240, 'repeat_max_minutes' => 360]);
        $spawn = MonsterOnLocation::first();
        DB::transaction(fn () => $this->service->killed($spawn, 1));
        $planned = $event->fresh()->next_start_at;
        self::assertTrue($planned->betweenIncluded(now()->addMinutes(240), now()->addMinutes(360)));
        self::assertSame($run->fresh()->finished_at->second, $planned->second);
        $this->travel(1)->minutes();
        DB::transaction(fn () => $this->service->killed($spawn, 1));
        $this->service->expireDue();
        self::assertTrue($planned->equalTo($event->fresh()->next_start_at));
    }

    public function test_item_quantity_is_rolled_once_and_matches_spawn_and_announcement(): void
    {
        $original = $this->launch('item');
        $event = AppearanceEvent::findOrFail($original->appearance_event_id);
        $entry = $event->poolEntries()->where('share_item_id', 7)->firstOrFail();
        app(AppearanceConfiguration::class)->savePool($event, [
            'target_id' => 7, 'weight' => 1, 'quantity_min' => 3, 'quantity_max' => 8,
        ], $entry->id);

        self::assertSame(1, $original->fresh()->snapshot['entry']['quantity']);
        self::assertSame(1, (int) ItemOnLocation::where('appearance_run_id', $original->id)->value('count'));
        $this->travel(2)->minutes();
        $this->service->expireDue();

        $run = Model::withoutEvents(fn () => $this->service->start($event->id));
        $quantity = $run->snapshot['entry']['quantity'];
        self::assertGreaterThanOrEqual(3, $quantity);
        self::assertLessThanOrEqual(8, $quantity);
        self::assertSame($quantity, (int) ItemOnLocation::where('appearance_run_id', $run->id)->value('count'));
        self::assertStringContainsString("({$quantity} шт.)", $run->announcements['start']['text']['ru']);
    }

    public function test_item_quantity_rejects_reversed_ranges_and_multiple_unstackable_items(): void
    {
        $run = $this->launch('item');
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $entry = $event->poolEntries()->where('share_item_id', 7)->firstOrFail();

        foreach ([[4, 2, true], [1, 2, false]] as [$min, $max, $stackable]) {
            DB::table('share_items')->where('id', 7)->update(['is_stackable' => $stackable]);
            try {
                app(AppearanceConfiguration::class)->savePool($event, [
                    'target_id' => 7, 'weight' => 1, 'quantity_min' => $min, 'quantity_max' => $max,
                ], $entry->id);
                self::fail('An invalid quantity range was accepted.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('quantity_max', $exception->errors());
            }
        }
        self::assertSame(1, $entry->fresh()->quantity);
        self::assertNull($entry->fresh()->quantity_max);
    }

    public function test_due_event_starts_once_and_clears_planned_date(): void
    {
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 1, 'repeat_max_minutes' => 1]);
        DB::transaction(fn () => $this->service->killed(MonsterOnLocation::first(), 1));
        self::assertSame(0, $this->service->startDue());
        $this->travel(61)->seconds();
        self::assertSame(1, Model::withoutEvents(fn () => $this->service->startDue()));
        self::assertSame(0, $this->service->startDue());
        self::assertSame(2, AppearanceRun::where('appearance_event_id', $event->id)->count());
        self::assertNull($event->fresh()->next_start_at);
    }

    public function test_expiry_plans_delay_and_does_not_start_again_immediately(): void
    {
        $run = $this->launch('item');
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 240, 'repeat_max_minutes' => 240]);
        $run->update(['expires_at' => now()->subSecond()]);
        self::assertSame(1, $this->service->expireDue());
        self::assertTrue($event->fresh()->next_start_at->equalTo($run->fresh()->finished_at->copy()->addMinutes(240)));
        self::assertSame(0, $this->service->startDue());
    }

    public function test_enabling_and_disabling_autostart_and_saving_unchanged_settings(): void
    {
        $configuration = app(AppearanceConfiguration::class);
        $settings = ['name' => 'Auto', 'type' => 'item', 'map_ids' => [1], 'duration_minutes' => 30,
            'auto_start_enabled' => 1, 'repeat_min_minutes' => 240, 'repeat_max_minutes' => 360];
        $event = $configuration->save($settings, null);
        $planned = $event->next_start_at;
        self::assertTrue($planned->betweenIncluded(now()->addMinutes(239), now()->addMinutes(361)));
        $this->travel(5)->minutes();
        $configuration->save($settings, $event);
        self::assertTrue($planned->equalTo($event->fresh()->next_start_at));
        $configuration->save([...$settings, 'repeat_min_minutes' => 60, 'repeat_max_minutes' => 60], $event);
        self::assertTrue(now()->addMinutes(60)->startOfSecond()->equalTo($event->fresh()->next_start_at));
        $configuration->save([...$settings, 'auto_start_enabled' => 0], $event);
        self::assertNull($event->fresh()->next_start_at);
        self::assertSame(0, $this->service->startDue());
    }

    public function test_finding_item_schedules_next_start_from_the_time_of_finding(): void
    {
        $run = $this->launch('item');
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 240, 'repeat_max_minutes' => 240]);
        $user = new User;
        $user->id = 1;
        $user->name = 'Finder';
        DB::transaction(fn () => $this->service->found(ItemOnLocation::first(), $user));
        self::assertTrue($run->fresh()->finished_at->copy()->addMinutes(240)->equalTo($event->fresh()->next_start_at));
    }

    public function test_disabling_autostart_during_run_keeps_run_but_does_not_schedule_next(): void
    {
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 1, 'repeat_max_minutes' => 1]);
        app(AppearanceConfiguration::class)->save(['name' => 'Disabled', 'type' => 'monster', 'map_ids' => [1],
            'duration_minutes' => 30, 'auto_start_enabled' => 0], $event);
        self::assertSame('active', $run->fresh()->status);
        DB::transaction(fn () => $this->service->killed(MonsterOnLocation::first(), 1));
        self::assertNull($event->fresh()->next_start_at);
    }

    public function test_invalid_interval_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(AppearanceConfiguration::class)->save(['name' => 'Bad', 'type' => 'item', 'map_ids' => [1],
            'duration_minutes' => 30, 'auto_start_enabled' => 1, 'repeat_min_minutes' => 360, 'repeat_max_minutes' => 240], null);
    }

    public function test_active_event_is_not_duplicated_and_uses_latest_interval_after_completion(): void
    {
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        app(AppearanceConfiguration::class)->save(['name' => 'Running', 'type' => 'monster', 'map_ids' => [1],
            'duration_minutes' => 30, 'auto_start_enabled' => 1, 'repeat_min_minutes' => 50, 'repeat_max_minutes' => 50], $event);
        self::assertNull($event->fresh()->next_start_at);
        self::assertSame(0, $this->service->startDue());
        DB::transaction(fn () => $this->service->killed(MonsterOnLocation::first(), 1));
        self::assertTrue($run->fresh()->finished_at->copy()->addMinutes(50)->equalTo($event->fresh()->next_start_at));
    }

    public function test_invalid_template_does_not_prevent_other_due_events_from_starting(): void
    {
        $one = $this->launch();
        $two = $this->launch();
        foreach ([$one, $two] as $run) {
            $event = AppearanceEvent::findOrFail($run->appearance_event_id);
            $event->update(['auto_start_enabled' => true, 'repeat_min_minutes' => 1, 'repeat_max_minutes' => 1]);
            DB::transaction(fn () => $this->service->killed(MonsterOnLocation::where('appearance_run_id', $run->id)->first(), 1));
        }
        AppearanceEvent::findOrFail($one->appearance_event_id)->poolEntries()->delete();
        $this->travel(61)->seconds();
        self::assertSame(1, Model::withoutEvents(fn () => $this->service->startDue()));
        self::assertNotNull(AppearanceEvent::findOrFail($one->appearance_event_id)->auto_start_error);
        self::assertSame(2, AppearanceRun::where('appearance_event_id', $two->appearance_event_id)->count());
    }

    public function test_content_migration_preserves_settings_and_active_run_snapshot(): void
    {
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        $snapshot = $run->snapshot;
        $migration = require base_path('database/migrations/2026_12_03_140000_normalize_appearance_event_content.php');
        $migration->down();
        $legacy = DB::table('appearance_events')->where('id', $event->id)->first();
        $pool = json_decode($legacy->pool, true);
        $messages = json_decode($legacy->messages, true);
        $migration->up();
        self::assertCount(count($pool), $event->poolEntries()->get());
        self::assertSame(array_sum(array_map('count', $messages)), $event->messageVariants()->count());
        self::assertSame($snapshot, $run->fresh()->snapshot);
        self::assertFalse(Schema::hasColumn('appearance_events', 'pool'));
    }

    public function test_more_than_one_hundred_variants_and_pool_records_can_be_stored(): void
    {
        $run = $this->launch();
        $event = AppearanceEvent::findOrFail($run->appearance_event_id);
        for ($i = 1000; $i < 1125; $i++) {
            DB::table('monsters')->insert(['id' => $i, 'name' => 'Test '.$i, 'hp' => 100]);
            app(AppearanceConfiguration::class)->savePool($event, ['target_id' => $i, 'weight' => 0, 'quantity' => 1], null);
            app(AppearanceConfiguration::class)->saveMessage($event, ['phase' => 'start', 'text' => ['ru' => "Строка 1\nСтрока 2", 'uk' => "Рядок 1\nРядок 2"]], null);
        }
        self::assertSame(127, $event->poolEntries()->count());
        self::assertSame(128, $event->messageVariants()->where('phase', 'start')->count());
        self::assertSame("Строка 1\nСтрока 2", $event->messageVariants()->where('id', $event->messageVariants()->max('id'))->first()->text['ru']);
    }

    public function test_message_cannot_be_edited_through_another_event(): void
    {
        $first = $this->launch();
        $second = $this->launch();
        $one = AppearanceEvent::findOrFail($first->appearance_event_id);
        $two = AppearanceEvent::findOrFail($second->appearance_event_id);
        $variant = $one->messageVariants()->first();
        $this->expectException(ModelNotFoundException::class);
        app(AppearanceConfiguration::class)->saveMessage($two, [
            'phase' => 'start', 'text' => ['ru' => 'Тест', 'uk' => 'Тест'],
        ], $variant->id);
    }

    public function test_start_selects_positive_weight_and_accessible_location_without_disclosing_location(): void
    {
        $run = $this->launch();
        self::assertSame(10, $run->location_id);
        self::assertSame(7, MonsterOnLocation::first()->monster_id);
        self::assertSame(6000, MonsterOnLocation::first()->hp_now);
        self::assertStringNotContainsString('SECRET LOCATION', json_encode($run->announcements));
        $this->expectException(ValidationException::class);
        $this->service->start($run->appearance_event_id);
    }

    public function test_kill_preserves_contributors_and_does_not_announce_twice(): void
    {
        $run = $this->launch();
        $spawn = MonsterOnLocation::first();
        DB::table('users')->insert([['id' => 1, 'name' => 'Hero'], ['id' => 2, 'name' => 'Other']]);
        DB::table('battle_monster_damage')->insert([
            ['battle_id' => 1, 'location_monster_id' => $spawn->id, 'user_id' => 1, 'damage' => 5],
            ['battle_id' => 1, 'location_monster_id' => $spawn->id, 'user_id' => 2, 'damage' => 0],
        ]);
        DB::transaction(fn () => $this->service->killed($spawn, 1));
        $saved = $run->fresh()->announcements;
        DB::transaction(fn () => $this->service->killed($spawn, 1));
        self::assertSame('killed', $run->fresh()->status);
        self::assertSame([1], $run->fresh()->snapshot['participant_ids']);
        self::assertSame($saved, $run->fresh()->announcements);
    }

    public function test_muted_monster_completes_appearance_event_without_announcing_victory(): void
    {
        DB::table('monsters')->where('id', 7)->update(['mute_defeat_announcement' => true]);
        $run = $this->launch();
        $startAnnouncements = $run->fresh()->announcements;
        $chat = Mockery::mock(ChatService::class);
        $chat->shouldNotReceive('sendSystem');
        $this->app->instance(ChatService::class, $chat);
        $this->service = app(AppearanceService::class); // чат внедряется в конструктор — пересобрать после подмены

        DB::transaction(fn () => $this->service->killed(MonsterOnLocation::firstOrFail(), 42));

        $finished = $run->fresh();
        self::assertSame('killed', $finished->status);
        self::assertSame(42, $finished->snapshot['battle_id']);
        self::assertSame($startAnnouncements, $finished->announcements);
    }

    public function test_expiry_waits_for_active_battle_and_cleans_up_once(): void
    {
        $run = $this->launch();
        $run->update(['expires_at' => now()->subSecond()]);
        $spawn = MonsterOnLocation::first();
        DB::table('battles')->insert(['id' => 1, 'status' => 1]);
        DB::table('battle_details')->insert(['battle_id' => 1, 'location_monster_id' => $spawn->id, 'status' => 1]);
        self::assertSame(0, $this->service->expireDue());
        DB::table('battles')->where('id', 1)->update(['status' => 0]);
        self::assertSame(1, $this->service->expireDue());
        self::assertSame(0, $this->service->expireDue());
        self::assertSame('expired', $run->fresh()->status);
        self::assertSame(0, $spawn->fresh()->active);
    }

    public function test_item_found_commits_finder_and_cannot_be_claimed_twice(): void
    {
        $run = $this->launch('item');
        $slot = ItemOnLocation::first();
        $user = new User;
        $user->id = 42;
        $user->name = 'Finder';
        DB::transaction(fn () => $this->service->found($slot, $user));
        self::assertSame('found', $run->fresh()->status);
        self::assertSame(42, $run->fresh()->snapshot['finder_user_id']);
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => $this->service->found($slot, $user));
    }

    public function test_expired_item_is_removed_and_cannot_expire_twice(): void
    {
        $run = $this->launch('item');
        $run->update(['expires_at' => now()->subSecond()]);
        self::assertSame(1, $this->service->expireDue());
        self::assertSame(0, ItemOnLocation::count());
        self::assertSame(0, DB::table('items')->count());
        self::assertSame(0, $this->service->expireDue());
    }

    public function test_finding_legacy_item_without_rarity_snapshot_uses_enum_from_catalog(): void
    {
        $run = $this->launch('item');
        $snapshot = $run->snapshot;
        unset($snapshot['target_rarity']);
        $run->update(['snapshot' => $snapshot]);
        $user = new User;
        $user->id = 42;
        $user->name = 'Finder';
        DB::transaction(fn () => $this->service->found(ItemOnLocation::first(), $user));
        self::assertSame('found', $run->fresh()->status);
        $message = app(AppearanceAnnouncement::class)->build(
            $run->fresh(), ['ru' => ':item', 'uk' => ':item'], $user->name,
        );
        $html = app(ChatMessageTranslator::class)->render($message, 'ru');
        self::assertStringContainsString('color: #339900;', $html);
        self::assertStringContainsString('/item/info/s/7', $html);
    }

    public function test_finding_item_after_deadline_is_rejected(): void
    {
        $run = $this->launch();
        $run->update(['type' => 'item', 'expires_at' => now()->subSecond()]);
        $slot = new ItemOnLocation;
        $slot->item_id = 1;
        $slot->appearance_run_id = $run->id;
        $user = new User;
        $user->id = 1;
        $user->name = 'Hero';
        $this->expectException(ValidationException::class);
        DB::transaction(fn () => $this->service->found($slot, $user));
    }
}
