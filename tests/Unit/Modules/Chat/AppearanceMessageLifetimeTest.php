<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Chat;

use App\Modules\Chat\Application\Jobs\BroadcastChatMessageExpiration;
use App\Modules\Chat\Domain\Enums\ChatChannel;
use App\Modules\Chat\Domain\Events\ChatMessageCreated;
use App\Modules\Chat\Infrastructure\Persistence\EloquentChatMessageRepository;
use App\Modules\Friend\Domain\Contracts\FriendRelationshipRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Party\Domain\Contracts\PartyRepositoryInterface;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

final class AppearanceMessageLifetimeTest extends TestCase
{
    private EloquentChatMessageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.appearance_chat_test', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        config()->set('database.default', 'appearance_chat_test');
        DB::purge('appearance_chat_test');
        self::assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('channel');
            $table->string('type');
            foreach (['user_id', 'target_user_id', 'clan_id', 'party_id', 'map_id'] as $column) {
                $table->integer($column)->nullable();
            }
            $table->text('message')->default('');
            $table->timestamps();
        });
        $friend = Mockery::mock(FriendRelationshipRepository::class);
        $friend->shouldReceive('getIgnoredUserIdsByPlayerId')->andReturn([]);
        $this->repository = new EloquentChatMessageRepository($friend, Mockery::mock(PartyRepositoryInterface::class));
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(12, 0, 0));
    }

    private function user(): User
    {
        $user = (new User)->forceFill(['id' => 99, 'player_id' => 99]);
        $user->setRelation('clanMembership', null);
        $user->setRelation('currentLocation', (new Location)->forceFill(['id' => 10, 'map_id' => 1]));

        return $user;
    }

    public function test_appearances_remain_for_two_hours_without_extending_other_system_messages(): void
    {
        foreach ([['system', 31], ['appearance', 31], ['appearance', 119], ['appearance', 120], ['appearance', 121], ['news', 3000], ['world_event', 31]] as $index => [$type, $age]) {
            DB::table('chat_messages')->insert(['id' => $index + 1, 'channel' => 'system', 'type' => $type, 'created_at' => now()->subMinutes($age), 'updated_at' => now()]);
        }
        foreach ([ChatChannel::Main, ChatChannel::Location, ChatChannel::Trade, ChatChannel::Clan, ChatChannel::Private] as $channel) {
            self::assertSame([2, 3, 6], $this->repository->filterValidIds($this->user(), $channel, range(1, 7)), $channel->value);
        }
        $systemIds = $this->repository->filterValidIds($this->user(), ChatChannel::System, range(1, 7));
        self::assertContains(3, $systemIds);
        self::assertNotContains(4, $systemIds);
        self::assertNotContains(5, $systemIds);
    }

    public function test_websocket_expiration_job_is_scheduled_for_two_hours(): void
    {
        Bus::fake([BroadcastChatMessageExpiration::class]);
        Event::fake([ChatMessageCreated::class]);
        $message = $this->repository->create(['channel' => 'system', 'type' => 'appearance', 'message' => 'Событие']);
        Bus::assertDispatched(BroadcastChatMessageExpiration::class, fn ($job) => $job->messageId === $message->id && $job->delay->equalTo(now()->addHours(2)));
    }
}
