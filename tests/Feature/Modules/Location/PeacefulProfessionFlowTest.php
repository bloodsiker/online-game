<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Location;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatMessageTranslator;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Domain\Services\InstantItemRewardService;
use App\Modules\Item\Domain\Services\ItemActionLogger;
use App\Modules\Item\Domain\Services\ItemRequirementService;
use App\Modules\Item\Domain\Services\ItemService;
use App\Modules\Location\Application\Jobs\BroadcastGatheringMapUpdate;
use App\Modules\Location\Domain\Events\GatheringMapUpdated;
use App\Modules\Location\Domain\Services\GatheringService;
use App\Modules\Player\Application\Services\HotbarService;
use App\Modules\Player\Domain\Services\PeacefulProfessionExperienceService;
use App\Modules\Player\Domain\Services\PlayerInjuryService;
use App\Modules\Quest\Domain\Services\QuestProgressService;
use App\Modules\Share\Infrastructure\Localization\LocalizedContentSeederQuery;
use App\Modules\Structure\Blacksmith\Infrastructure\Persistence\EloquentBlacksmithReadRepository;
use App\Modules\Structure\Workshop\Application\UseCases\CraftProfessionItem;
use App\Modules\Structure\Workshop\Application\UseCases\GetWorkshopPage;
use App\Modules\Structure\Workshop\Application\UseCases\LearnRecipe;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class PeacefulProfessionFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        $this->createTables();
        $this->seedPlayerAndProfession();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_resource_is_reserved_completed_and_respawned_with_profession_experience(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();

        $backpack = Mockery::mock(BackpackService::class);
        $backpackItem = new Backpack;
        $backpackItem->count = 5;
        $backpack->shouldReceive('addItemByShareItem')->once()->andReturn($backpackItem);
        $chat = Mockery::mock(ChatService::class);
        $chat->shouldReceive('sendLootToUser')
            ->once()
            ->with(Mockery::type(User::class), Mockery::on(fn ($message): bool => $message instanceof LocalizedChatMessage
                && app(ChatMessageTranslator::class)->render($message, 'ru') === 'Вы получили вещь <b>Лечебная трава</b> 1 шт. (в рюкзаке 5 шт.)'));
        $service = new GatheringService($backpack, $chat);
        $user = User::query()->findOrFail(1);

        $state = $service->state($user);
        $this->assertCount(1, $state['nodes']);
        $this->assertSame('/herb-transparent.png', $state['nodes'][0]['image']);
        $nodeId = $state['nodes'][0]['id'];
        $previousPosition = DB::table('gathering_nodes')->where('id', $nodeId)->first(['x_percent', 'y_percent']);

        $started = $service->start($user, $nodeId);
        $this->assertTrue($started->ok);
        $this->assertDatabaseHas('gathering_attempts', ['player_id' => 1, 'gathering_node_id' => $nodeId]);

        Carbon::setTestNow('2026-08-29 12:00:05');
        $completed = $service->complete($user);

        $this->assertTrue($completed->ok);
        $this->assertSame('/herb-transparent.png', $completed->data['reward']['image']);
        $this->assertDatabaseMissing('gathering_attempts', ['player_id' => 1]);
        $this->assertDatabaseHas('player_skills', ['player_id' => 1, 'skill_id' => 10, 'exp' => 7]);
        $this->assertNotNull(DB::table('gathering_nodes')->where('id', $nodeId)->value('respawn_at'));
        $depleted = $service->state($user);
        $this->assertTrue($depleted['enabled']);
        $this->assertSame([], $depleted['nodes']);
        $this->assertNull($depleted['message']);
        $newPosition = DB::table('gathering_nodes')->where('id', $nodeId)->first(['x_percent', 'y_percent']);
        $this->assertGreaterThanOrEqual(18, hypot((float) $newPosition->x_percent - (float) $previousPosition->x_percent, (float) $newPosition->y_percent - (float) $previousPosition->y_percent));
    }

    public function test_gathering_changes_are_broadcast_and_delayed_updates_are_queued(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        Event::fake([GatheringMapUpdated::class]);
        Queue::fake([BroadcastGatheringMapUpdate::class]);
        $this->seedGatheringResource();

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('addItemByShareItem')->once()->andReturn(new Backpack);
        $service = $this->gatheringService($backpack);
        $user = User::query()->findOrFail(1);
        $nodeId = $service->state($user)['nodes'][0]['id'];

        $this->assertTrue($service->start($user, $nodeId)->ok);
        Event::assertDispatched(
            GatheringMapUpdated::class,
            fn (GatheringMapUpdated $event): bool => $event->mapId === 1
                && $event->nodeId === $nodeId
                && $event->reason === 'attempt-started',
        );
        Queue::assertPushed(
            BroadcastGatheringMapUpdate::class,
            fn (BroadcastGatheringMapUpdate $job): bool => $job->reason === 'attempt-expired',
        );

        Carbon::setTestNow('2026-08-29 12:00:05');
        $this->assertTrue($service->complete($user)->ok);
        Event::assertDispatched(
            GatheringMapUpdated::class,
            fn (GatheringMapUpdated $event): bool => $event->reason === 'resource-collected',
        );
        Queue::assertPushed(
            BroadcastGatheringMapUpdate::class,
            fn (BroadcastGatheringMapUpdate $job): bool => $job->reason === 'resource-respawned',
        );
    }

    public function test_tool_speed_bonus_percent_reduces_gathering_time(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();
        DB::table('share_items')->where('id', 20)->update(['gathering_speed_bonus_percent' => 50]);

        $backpack = Mockery::mock(BackpackService::class);
        $service = $this->gatheringService($backpack);
        $user = User::query()->findOrFail(1);

        $state = $service->state($user);
        $this->assertSame(3, $state['nodes'][0]['gatherTime']);

        $nodeId = $state['nodes'][0]['id'];
        $this->assertTrue($service->start($user, $nodeId)->ok);
        $this->assertDatabaseHas('gathering_attempts', [
            'player_id' => 1,
            'completes_at' => '2026-08-29 12:00:03',
        ]);
    }

    public function test_gathering_cannot_start_while_lockpicking_is_active(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();
        $service = $this->gatheringService(Mockery::mock(BackpackService::class));
        $user = User::query()->findOrFail(1);
        $nodeId = $service->state($user)['nodes'][0]['id'];

        DB::table('lockpicking_attempts')->insert([
            'player_id' => 1,
            'expires_at' => now()->addMinute(),
        ]);

        $result = $service->start($user, $nodeId);

        $this->assertFalse($result->ok);
        $this->assertSame('Сначала завершите взлом сундука.', $result->message);
        $this->assertDatabaseMissing('gathering_attempts', ['player_id' => 1]);
    }

    public function test_guaranteed_double_chance_awards_two_resources(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();
        DB::table('share_items')->where('id', 20)->update(['gathering_double_chance_percent' => 100]);

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('addItemByShareItem')->once()->with(Mockery::any(), Mockery::any(), 2)->andReturn(new Backpack);
        $service = $this->gatheringService($backpack);
        $user = User::query()->findOrFail(1);
        $nodeId = $service->state($user)['nodes'][0]['id'];

        $this->assertTrue($service->start($user, $nodeId)->ok);

        Carbon::setTestNow('2026-08-29 12:00:05');
        $completed = $service->complete($user);

        $this->assertTrue($completed->ok);
        $this->assertSame(2, $completed->data['reward']['count']);
        $this->assertTrue($completed->data['reward']['isDouble']);
    }

    public function test_bonus_resources_respect_zero_and_hundred_percent_chances(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();
        DB::table('share_items')->insert([
            ['id' => 11, 'type' => 'resource', 'name' => 'Смола', 'image' => '/resin.png', 'rarity' => 'common'],
            ['id' => 12, 'type' => 'resource', 'name' => 'Кора', 'image' => '/bark.png', 'rarity' => 'common'],
        ]);
        DB::table('share_item_has_items')->insert([
            ['parent_item_id' => 10, 'share_item_id' => 11, 'min_count' => 2, 'max_count' => 2, 'drop_chance' => 100],
            ['parent_item_id' => 10, 'share_item_id' => 12, 'min_count' => 1, 'max_count' => 1, 'drop_chance' => 0],
        ]);

        $backpack = Mockery::mock(BackpackService::class);
        $primaryBackpackItem = new Backpack;
        $primaryBackpackItem->count = 4;
        $backpack->shouldReceive('addItemByShareItem')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn ($item): bool => (int) $item->id === 10), 1)
            ->andReturn($primaryBackpackItem);
        $bonusBackpackItem = new Backpack;
        $bonusBackpackItem->count = 7;
        $backpack->shouldReceive('addItemByShareItem')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn ($item): bool => (int) $item->id === 11), 2)
            ->andReturn($bonusBackpackItem);

        $chat = Mockery::mock(ChatService::class);
        $chat->shouldReceive('sendLootToUser')
            ->once()
            ->with(
                Mockery::type(User::class),
                Mockery::on(fn ($message): bool => $message instanceof LocalizedChatMessage
                    && app(ChatMessageTranslator::class)->render($message, 'ru') === 'Вы получили вещь <b>Лечебная трава</b> 1 шт. (в рюкзаке 4 шт.) Дополнительно: <b>Смола</b> 2 шт. (в рюкзаке 7 шт.)'),
            );
        $service = new GatheringService($backpack, $chat);
        $user = User::query()->findOrFail(1);
        $nodeId = $service->state($user)['nodes'][0]['id'];
        $this->assertTrue($service->start($user, $nodeId)->ok);

        Carbon::setTestNow('2026-08-29 12:00:05');
        $completed = $service->complete($user);

        $this->assertTrue($completed->ok);
        $this->assertSame([[
            'shareItemId' => 11,
            'name' => 'Смола',
            'image' => '/resin.png',
            'count' => 2,
            'backpackCount' => 7,
        ]], $completed->data['bonusRewards']);
        $this->assertStringContainsString('Также найдено: Смола ×2', $completed->message);
    }

    public function test_required_tool_is_accepted_in_either_hand(): void
    {
        $this->seedGatheringResource();

        $backpack = Mockery::mock(BackpackService::class);
        $service = $this->gatheringService($backpack);

        $rightHandState = $service->state(User::query()->findOrFail(1));
        $this->assertTrue($rightHandState['nodes'][0]['canGather']);

        DB::table('player_equipments')->where('player_id', 1)->update([
            'hand_left' => 200,
            'hand_right' => null,
        ]);

        $leftHandState = $service->state(User::query()->findOrFail(1));
        $this->assertTrue($leftHandState['nodes'][0]['canGather']);
    }

    public function test_multiple_players_can_gather_one_resource_but_only_first_to_complete_receives_it(): void
    {
        Carbon::setTestNow('2026-08-29 12:00:00');
        $this->seedGatheringResource();
        $this->seedSecondGatherer();

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('addItemByShareItem')->once()->andReturn(new Backpack);
        $service = $this->gatheringService($backpack);
        $firstPlayer = User::query()->findOrFail(1);
        $secondPlayer = User::query()->findOrFail(2);
        $nodeId = $service->state($firstPlayer)['nodes'][0]['id'];

        $this->assertTrue($service->start($firstPlayer, $nodeId)->ok);
        $secondPlayerState = $service->state($secondPlayer);
        $this->assertTrue($secondPlayerState['nodes'][0]['busy']);
        $this->assertSame(1, $secondPlayerState['nodes'][0]['gatheringPlayersCount']);
        $this->assertTrue($secondPlayerState['nodes'][0]['canGather']);
        $this->assertTrue($service->start($secondPlayer, $nodeId)->ok);
        $this->assertDatabaseCount('gathering_attempts', 2);

        Carbon::setTestNow('2026-08-29 12:00:05');
        $this->assertTrue($service->complete($firstPlayer)->ok);

        $secondResult = $service->complete($secondPlayer);
        $this->assertFalse($secondResult->ok);
        $this->assertSame(200, $secondResult->httpCode);
        $this->assertSame('Добыча не удалась: ресурс уже собран другим игроком.', $secondResult->message);
        $this->assertDatabaseMissing('gathering_attempts', ['player_id' => 2]);
        $this->assertDatabaseHas('player_skills', ['player_id' => 1, 'skill_id' => 10, 'exp' => 7]);
        $this->assertDatabaseHas('player_skills', ['player_id' => 2, 'skill_id' => 10, 'exp' => 0]);
    }

    public function test_second_tool_cannot_be_equipped_when_another_tool_is_in_hand(): void
    {
        $this->seedGatheringResource();
        DB::table('items')->insert(['id' => 201, 'share_item_id' => 21]);
        DB::table('backpacks')->insert([
            'user_id' => 1,
            'item_id' => 201,
            'equipped' => false,
            'count' => 1,
        ]);

        $requirements = Mockery::mock(ItemRequirementService::class);
        $requirements->shouldNotReceive('check');
        $injuries = new PlayerInjuryService(Mockery::mock(RandomizerInterface::class));

        $service = new ItemService(
            Mockery::mock(BackpackService::class),
            Mockery::mock(HotbarService::class),
            $injuries,
            $requirements,
            Mockery::mock(QuestProgressService::class),
            Mockery::mock(ItemActionLogger::class),
            new InstantItemRewardService,
        );

        $error = $service->equip(User::query()->findOrFail(1), 201);

        $this->assertSame('В руках уже находится инструмент.', $error);
        $this->assertDatabaseHas('player_equipments', [
            'player_id' => 1,
            'hand_left' => null,
            'hand_right' => 200,
        ]);
        $this->assertDatabaseHas('backpacks', [
            'item_id' => 201,
            'equipped' => false,
        ]);
    }

    public function test_two_magic_weapons_of_the_same_kind_cannot_be_held_together(): void
    {
        $this->seedGatheringResource();
        DB::table('player_equipments')->where('player_id', 1)->update(['hand_left' => null, 'hand_right' => null]);
        $base = (array) DB::table('share_items')->where('id', 21)->first();
        foreach ([31 => 12, 32 => 12, 33 => 11] as $id => $skillId) {
            DB::table('share_items')->insert(['id' => $id, 'type' => 'weapon', 'skill_id' => $skillId] + array_diff_key($base, ['id' => 1, 'type' => 1, 'skill_id' => 1]));
            DB::table('items')->insert(['id' => $id * 10, 'share_item_id' => $id]);
            DB::table('backpacks')->insert(['user_id' => 1, 'item_id' => $id * 10, 'equipped' => false, 'count' => 1]);
        }

        $requirements = Mockery::mock(ItemRequirementService::class);
        $requirements->shouldReceive('check')->andReturnNull();
        $service = new ItemService(
            Mockery::mock(BackpackService::class),
            Mockery::mock(HotbarService::class),
            new PlayerInjuryService(Mockery::mock(RandomizerInterface::class)),
            $requirements,
            Mockery::mock(QuestProgressService::class),
            Mockery::mock(ItemActionLogger::class),
            new InstantItemRewardService,
        );
        $user = fn (): User => User::query()->findOrFail(1);

        $this->assertNull($service->equip($user(), 310));
        $this->assertSame('Нельзя держать в руках два магических оружия одного вида.', $service->equip($user(), 320));
        $this->assertNull($service->equip($user(), 330));
        $this->assertDatabaseHas('player_equipments', ['player_id' => 1, 'hand_left' => 310, 'hand_right' => 330]);
    }

    public function test_item_cannot_be_equipped_into_hands_blocked_by_injuries(): void
    {
        config()->set('injuries.enabled', true);
        $this->seedGatheringResource();
        DB::table('player_equipments')->where('player_id', 1)->update(['hand_right' => null]);
        DB::table('items')->insert(['id' => 201, 'share_item_id' => 21]);
        DB::table('backpacks')->insert([
            'user_id' => 1,
            'item_id' => 201,
            'equipped' => false,
            'count' => 1,
        ]);
        DB::table('player_injuries')->insert([
            [
                'player_id' => 1,
                'injury_type_id' => 1,
                'body_part' => 'left_hand',
                'severity' => 1,
                'applied_at' => now(),
                'expires_at' => now()->addMinutes(15),
            ],
            [
                'player_id' => 1,
                'injury_type_id' => 2,
                'body_part' => 'right_hand',
                'severity' => 1,
                'applied_at' => now(),
                'expires_at' => now()->addMinutes(15),
            ],
        ]);

        $requirements = Mockery::mock(ItemRequirementService::class);
        $requirements->shouldReceive('check')->zeroOrMoreTimes()->andReturnNull(); // травма отсекает надевание до проверки требований
        $service = new ItemService(
            Mockery::mock(BackpackService::class),
            Mockery::mock(HotbarService::class),
            new PlayerInjuryService(Mockery::mock(RandomizerInterface::class)),
            $requirements,
            Mockery::mock(QuestProgressService::class),
            Mockery::mock(ItemActionLogger::class),
            new InstantItemRewardService,
        );

        $error = $service->equip(User::query()->findOrFail(1), 201);

        $this->assertStringContainsString('бинт ещё действует', $error);
        $this->assertDatabaseHas('player_equipments', [
            'player_id' => 1,
            'hand_left' => null,
            'hand_right' => null,
        ]);
        $this->assertDatabaseHas('backpacks', ['item_id' => 201, 'equipped' => false]);
    }

    public function test_stale_active_battle_on_another_location_does_not_block_gathering(): void
    {
        $this->seedGatheringResource();
        DB::table('battles')->insert(['id' => 50, 'location_id' => 999, 'status' => 1]);
        DB::table('battle_details')->insert([
            'battle_id' => 50,
            'user_id' => 1,
            'status' => 1,
        ]);

        $backpack = Mockery::mock(BackpackService::class);
        $service = $this->gatheringService($backpack);

        $stateOutsideBattleLocation = $service->state(User::query()->findOrFail(1));
        $this->assertTrue($stateOutsideBattleLocation['enabled']);

        DB::table('battles')->where('id', 50)->update(['location_id' => 1]);

        $stateOnBattleLocation = $service->state(User::query()->findOrFail(1));
        $this->assertFalse($stateOnBattleLocation['enabled']);
        $this->assertSame('Во время боя добыча ресурсов недоступна.', $stateOnBattleLocation['message']);
    }

    public function test_recipe_book_is_consumed_once_and_learned_recipe_crafts_one_item_without_failure(): void
    {
        $this->seedRecipe();
        $user = User::query()->findOrFail(1);

        $learned = (new LearnRecipe)->execute($user, 30);

        $this->assertTrue($learned->ok);
        $this->assertDatabaseHas('player_recipes', ['player_id' => 1, 'share_recipe_id' => 1]);
        $this->assertDatabaseMissing('backpacks', ['item_id' => 301]);

        $backpack = Mockery::mock(BackpackService::class);
        $backpack->shouldReceive('giveItemsByShareItem')->once()->andReturn([new Backpack]);
        $crafted = (new CraftProfessionItem($backpack, new PeacefulProfessionExperienceService))->execute($user, 1, 1);

        $this->assertTrue($crafted->ok);
        $this->assertDatabaseMissing('backpacks', ['item_id' => 401]);
        $this->assertDatabaseHas('player_skills', ['player_id' => 1, 'skill_id' => 10, 'exp' => 7]);
    }

    public function test_workshop_displays_the_configured_recipe_order_before_new_recipes(): void
    {
        $this->seedRecipe();
        DB::table('share_items')->insert([
            ['id' => 33, 'type' => 'recipe', 'name' => 'Второй рецепт', 'skill_id' => 10, 'skill_lvl' => 1],
            ['id' => 34, 'type' => 'recipe', 'name' => 'Новый рецепт', 'skill_id' => 10, 'skill_lvl' => 1],
        ]);
        DB::table('share_recipes')->insert([
            ['id' => 2, 'share_item_id' => 33, 'kraft_item_id' => 31, 'unlock_type' => 'learnable', 'sort_order' => 1],
            ['id' => 3, 'share_item_id' => 34, 'kraft_item_id' => 31, 'unlock_type' => 'learnable', 'sort_order' => 0],
        ]);
        $collector = Mockery::mock(ItemTooltipCollector::class);
        $collector->shouldReceive('collectFrom')->andReturnSelf();
        $collector->shouldReceive('all')->andReturn([]);
        $collector->shouldReceive('renderScript')->andReturn('');
        $page = (new GetWorkshopPage($collector))->execute(user: User::findOrFail(1), structureId: 1, learnedOnly: false);
        $this->assertSame([2, 1, 3], array_column($page['recipes'], 'id'));
    }

    public function test_blacksmith_orders_single_use_recipes_by_the_same_setting(): void
    {
        $this->seedRecipe(unlockType: 'single_use');
        DB::table('share_items')->insert(['id' => 33, 'type' => 'recipe', 'name' => 'Второй рецепт', 'skill_id' => 10, 'skill_lvl' => 1]);
        DB::table('share_recipes')->insert(['id' => 2, 'share_item_id' => 33, 'kraft_item_id' => 31, 'unlock_type' => 'single_use', 'sort_order' => 1]);
        DB::table('items')->insert(['id' => 302, 'share_item_id' => 33]);
        DB::table('backpacks')->insert(['user_id' => 1, 'item_id' => 302, 'count' => 1]);
        $recipes = app(EloquentBlacksmithReadRepository::class)->getCraftRecipes(User::findOrFail(1));
        $this->assertSame([33, 30], $recipes->map(fn ($row) => (int) $row->item->share_item_id)->all());
    }

    public function test_workshop_profession_tabs_find_translated_recipes_in_both_locales(): void
    {
        $this->seedRecipe();
        $collector = Mockery::mock(ItemTooltipCollector::class);
        $collector->shouldReceive('collectFrom')->andReturnSelf();
        $collector->shouldReceive('all')->andReturn([]);
        $collector->shouldReceive('renderScript')->andReturn('');
        $page = new GetWorkshopPage($collector);
        $user = User::query()->findOrFail(1);

        foreach (['ru', 'uk'] as $locale) {
            app()->setLocale($locale);
            foreach (['Алхимик' => 'Алхімік', 'Ремесленник' => 'Ремісник', 'Колдун' => 'Чаклун', 'Ювелир' => 'Ювелір', 'Кулинар' => 'Кулінар'] as $ru => $uk) {
                DB::table('skills')->where('id', 10)->update(['name' => json_encode(['ru' => $ru, 'uk' => $uk])]);
                $all = $page->execute(user: $user, structureId: 1, skillNames: [$ru], learnedOnly: false);
                $this->assertCount(1, $all['recipes']);
                $this->assertSame($locale === 'uk' ? $uk : $ru, $all['recipes'][0]['professionName']);
                $this->assertFalse($all['recipes'][0]['learned']);

                $wrongTab = $page->execute(user: $user, structureId: 1, skillNames: ['Другая профессия'], learnedOnly: false);
                $this->assertSame([], $wrongTab['recipes']);
            }
        }

        $notLearned = $page->execute(user: $user, structureId: 1, skillNames: ['Кулинар'], learnedOnly: true);
        $this->assertSame([], $notLearned['recipes']);
        DB::table('player_recipes')->insert(['player_id' => 1, 'share_recipe_id' => 1]);
        $learned = $page->execute(user: $user, structureId: 1, skillNames: ['Кулинар'], learnedOnly: true);
        $this->assertCount(1, $learned['recipes']);
        $this->assertTrue($learned['recipes'][0]['learned']);
    }

    public function test_single_use_recipe_cannot_be_learned_or_consumed(): void
    {
        $this->seedRecipe('single_use');
        $user = User::query()->findOrFail(1);

        $result = (new LearnRecipe)->execute($user, 30);

        $this->assertFalse($result->ok);
        $this->assertSame('Этот рецепт является одноразовым и не может быть изучен.', $result->message);
        $this->assertDatabaseMissing('player_recipes', ['player_id' => 1, 'share_recipe_id' => 1]);
        $this->assertDatabaseHas('backpacks', ['user_id' => 1, 'item_id' => 301, 'count' => 1]);
    }

    private function gatheringService(BackpackService $backpackService): GatheringService
    {
        $chatService = Mockery::mock(ChatService::class);
        $chatService->shouldReceive('sendLootToUser')->zeroOrMoreTimes();

        return new GatheringService($backpackService, $chatService);
    }

    private function seedPlayerAndProfession(): void
    {
        DB::table('races')->insert(['id' => 1, 'name' => 'Человек']);
        DB::table('players')->insert(['id' => 1, 'user_id' => 1, 'race_id' => 1, 'hp_now' => 100]);
        DB::table('maps')->insert(['id' => 1, 'name' => 'Заросшая дорога']);
        DB::table('locations')->insert(['id' => 1, 'map_id' => 1, 'name' => 'Поляна']);
        DB::table('users')->insert(['id' => 1, 'player_id' => 1, 'location_id' => 1, 'name' => 'Игрок', 'email' => 'player@test.local', 'password' => 'x']);
        LocalizedContentSeederQuery::forTable('skills')->insert(['id' => 10, 'name' => 'Травник', 'type' => 'peaceful']);
        DB::table('skill_level_requirements')->insert([
            ['skill_id' => 10, 'lvl' => 1, 'exp_required' => 100, 'exp_diff' => 100],
            ['skill_id' => 10, 'lvl' => 2, 'exp_required' => 400, 'exp_diff' => 300],
        ]);
    }

    private function seedGatheringResource(): void
    {
        DB::table('share_items')->insert(['id' => 20, 'type' => 'tool', 'name' => 'Серп', 'image' => '/serp.png', 'slot' => 'hand', 'rarity' => 'common', 'tool_family' => 'sickle', 'gathering_speed_bonus_percent' => 0]);
        DB::table('share_items')->insert(['id' => 21, 'type' => 'tool', 'name' => 'Кирка', 'image' => '/pick.png', 'slot' => 'hand', 'rarity' => 'common', 'tool_family' => 'pickaxe', 'gathering_speed_bonus_percent' => 0]);
        DB::table('share_items')->insert(['id' => 10, 'type' => 'resource', 'name' => 'Лечебная трава', 'image' => '/herb.png', 'transparent_image' => '/herb-transparent.png', 'rarity' => 'common', 'skill_id' => 10, 'skill_lvl' => 1, 'skill_exp' => 7, 'gathering_time_seconds' => 5, 'gathering_respawn_seconds' => 30, 'gathering_tool_family' => 'sickle']);
        DB::table('items')->insert(['id' => 200, 'share_item_id' => 20]);
        DB::table('player_equipments')->insert(['player_id' => 1, 'hand_left' => null, 'hand_right' => 200]);
        DB::table('map_gathering_resources')->insert(['id' => 1, 'map_id' => 1, 'share_item_id' => 10, 'max_active' => 1, 'min_x' => 10, 'max_x' => 90, 'min_y' => 20, 'max_y' => 70]);
    }

    private function seedSecondGatherer(): void
    {
        DB::table('players')->insert(['id' => 2, 'user_id' => 2, 'race_id' => 1, 'hp_now' => 100]);
        DB::table('users')->insert(['id' => 2, 'player_id' => 2, 'location_id' => 1, 'name' => 'Другой игрок', 'email' => 'player2@test.local', 'password' => 'x']);
        DB::table('items')->insert(['id' => 202, 'share_item_id' => 20]);
        DB::table('player_equipments')->insert(['player_id' => 2, 'hand_left' => null, 'hand_right' => 202]);
    }

    private function seedRecipe(string $unlockType = 'learnable'): void
    {
        DB::table('share_items')->insert(['id' => 30, 'type' => 'recipe', 'name' => 'Рецепт настоя', 'image' => '/recipe.png', 'rarity' => 'common', 'skill_id' => 10, 'skill_lvl' => 1, 'skill_exp' => 7]);
        DB::table('share_items')->insert(['id' => 31, 'type' => 'potion', 'name' => 'Травяной настой', 'image' => '/potion.png', 'rarity' => 'common']);
        DB::table('share_items')->insert(['id' => 32, 'type' => 'resource', 'name' => 'Трава', 'image' => '/herb.png', 'rarity' => 'common']);
        DB::table('share_recipes')->insert(['id' => 1, 'share_item_id' => 30, 'kraft_item_id' => 31, 'percent' => 100, 'unlock_type' => $unlockType]);
        DB::table('share_recipe_has_items')->insert(['share_recipe_id' => 1, 'share_item_id' => 32, 'count' => 2]);
        DB::table('items')->insert([
            ['id' => 301, 'share_item_id' => 30],
            ['id' => 401, 'share_item_id' => 32],
        ]);
        DB::table('backpacks')->insert([
            ['user_id' => 1, 'item_id' => 301, 'equipped' => 0, 'count' => 1],
            ['user_id' => 1, 'item_id' => 401, 'equipped' => 0, 'count' => 2],
        ]);
        DB::table('player_skills')->insert(['player_id' => 1, 'skill_id' => 10, 'lvl' => 1, 'exp' => 0, 'exp_up' => 100, 'exp_diff' => 100]);
        DB::table('structures')->insert(['id' => 1, 'type' => 'workshop', 'name' => 'Мастерской дом', 'location_id' => 1]);
    }

    private function createTables(): void
    {
        // Completion also records gathering statistics; keep the isolated fixture current.
        Schema::create('player_gathering_stats', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedBigInteger('total_gathered')->default(0);
            $table->timestamps();
            $table->unique(['player_id', 'share_item_id']);
        });
        Schema::create('races', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('players', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('race_id');
            $table->integer('hp_now')->default(100);
            $table->timestamps();
        });
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id')->nullable();
            $table->unsignedBigInteger('dungeon_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('location_id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamps();
        });
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('skill_level_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('skill_id');
            $table->unsignedInteger('lvl');
            $table->unsignedInteger('exp_required');
            $table->unsignedInteger('exp_diff');
        });
        Schema::create('player_skills', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('skill_id');
            $table->integer('lvl')->default(1);
            $table->integer('exp')->default(0);
            $table->integer('exp_up')->default(100);
            $table->integer('exp_diff')->default(100);
            $table->timestamps();
        });
        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('transparent_image')->nullable();
            $table->string('rarity')->default('common');
            $table->string('slot')->nullable();
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->integer('skill_lvl')->nullable();
            $table->integer('skill_exp')->nullable();
            $table->integer('gathering_time_seconds')->nullable();
            $table->integer('gathering_respawn_seconds')->nullable();
            $table->string('tool_family')->nullable();
            $table->unsignedTinyInteger('gathering_speed_bonus_percent')->default(0);
            $table->unsignedTinyInteger('gathering_double_chance_percent')->default(0);
            $table->string('gathering_tool_family')->nullable();
            $table->boolean('is_stackable')->default(true);
            $table->integer('count_use')->default(0);
            $table->timestamps();
        });
        Schema::create('share_item_has_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_item_id');
            $table->unsignedBigInteger('share_item_id');
            $table->integer('min_count');
            $table->integer('max_count');
            $table->integer('drop_chance');
            $table->timestamps();
        });
        Schema::create('items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->integer('count_use')->default(0);
            $table->timestamps();
        });
        Schema::create('backpacks', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('item_id');
            $table->boolean('equipped')->default(false);
            $table->integer('count')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('player_equipments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('hand_left')->nullable();
            $table->unsignedBigInteger('hand_right')->nullable();
            $table->timestamps();
        });
        Schema::create('player_injuries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('injury_type_id')->nullable();
            $table->string('body_part');
            $table->unsignedTinyInteger('severity');
            $table->timestamp('applied_at');
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::create('injury_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('body_part');
            $table->unsignedTinyInteger('severity');
            $table->string('image')->nullable();
            $table->unsignedInteger('duration_seconds');
            $table->unsignedInteger('drop_weight')->default(1);
            $table->json('stat_modifiers')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('map_gathering_resources', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id');
            $table->unsignedBigInteger('share_item_id');
            $table->integer('max_active');
            $table->integer('min_x');
            $table->integer('max_x');
            $table->integer('min_y');
            $table->integer('max_y');
            $table->timestamps();
        });
        Schema::create('gathering_nodes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_gathering_resource_id');
            $table->decimal('x_percent', 5, 2);
            $table->decimal('y_percent', 5, 2);
            $table->timestamp('respawn_at')->nullable();
            $table->timestamps();
        });
        Schema::create('gathering_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id')->unique();
            $table->unsignedBigInteger('gathering_node_id');
            $table->unsignedBigInteger('location_id');
            $table->timestamp('completes_at');
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::create('lockpicking_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id')->unique();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::create('battles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
        Schema::create('battle_details', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('battle_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
        Schema::create('share_recipes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedBigInteger('kraft_item_id')->nullable();
            $table->integer('percent')->default(100);
            $table->string('unlock_type')->default('single_use');
            $table->timestamps();
        });
        Schema::create('share_recipe_has_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedBigInteger('share_recipe_id');
            $table->unsignedBigInteger('share_item_id');
            $table->integer('count');
            $table->timestamps();
        });
        Schema::create('player_recipes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('share_recipe_id');
            $table->timestamps();
            $table->unique(['player_id', 'share_recipe_id']);
        });
        Schema::create('structures', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('name');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->timestamps();
        });
    }
}
