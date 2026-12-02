<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Interface;

use App\Modules\Interface\Application\Listeners\BroadcastOnlinePlayerMovement;
use App\Modules\Interface\Application\Listeners\SendOnlineLocationsFromSocket;
use App\Modules\Interface\Domain\Events\OnlinePlayerMoved;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Reverb\Application;
use Laravel\Reverb\Connection;
use Laravel\Reverb\Contracts\WebSocketConnection;
use Laravel\Reverb\Events\MessageReceived;
use Laravel\Reverb\Protocols\Pusher\Channels\PresenceChannel;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;
use Tests\TestCase;

final class OnlineLocationPresenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('dungeon_id')->nullable();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_id');
            $table->timestamps();
        });
        DB::table('locations')->insert([['id' => 3], ['id' => 4]]);
        DB::table('users')->insert([['id' => 1, 'location_id' => 3], ['id' => 2, 'location_id' => 4]]);
    }

    public function test_movement_is_broadcast_only_after_the_new_location_is_committed(): void
    {
        Event::forget(UserLocationChanged::class);
        Event::listen(UserLocationChanged::class, BroadcastOnlinePlayerMovement::class);
        Event::fake([OnlinePlayerMoved::class]);

        DB::transaction(function (): void {
            $user = User::without('player')->findOrFail(1);
            $user->location_id = 4;
            $user->save();
            Event::assertNotDispatched(OnlinePlayerMoved::class);
        });

        Event::assertDispatchedOnce(OnlinePlayerMoved::class);
        Event::assertDispatched(OnlinePlayerMoved::class, function (OnlinePlayerMoved $event): bool {
            return $event->broadcastOn()->name === 'presence-online'
                && $event->broadcastWith() === ['user_id' => 1, 'location_id' => 4, 'location_scope' => 'world'];
        });
    }

    public function test_socket_snapshot_uses_current_locations_and_only_includes_channel_members(): void
    {
        $application = new Application('test', 'test', 'test', 30, 30, ['*'], 10_000);
        $socket = $this->mock(WebSocketConnection::class);
        $socket->shouldReceive('id')->andReturn(1);
        $socket->shouldReceive('send')->once()->withArgs(function (string $message): bool {
            $payload = json_decode($message, true, flags: JSON_THROW_ON_ERROR);

            return $payload === [
                'event' => 'online.locations.snapshot',
                'channel' => 'presence-online',
                'data' => ['locations' => [['user_id' => 1, 'lvl' => 0, 'location_id' => 4, 'location_scope' => 'world']]],
            ];
        });
        $connection = new Connection($socket, $application, null);
        $presence = $this->mock(PresenceChannel::class);
        $presence->shouldReceive('subscribed')->with($connection)->andReturnTrue();
        $presence->shouldReceive('data')->once()->andReturn(['presence' => [
            'ids' => ['1'],
            'hash' => ['1' => ['location_id' => 3]],
        ]]);
        $manager = $this->mock(ChannelManager::class);
        $manager->shouldReceive('for')->with($application)->andReturnSelf();
        $manager->shouldReceive('find')->with('presence-online')->andReturn($presence);

        DB::table('users')->where('id', 1)->update(['location_id' => 4]);
        $event = new MessageReceived($connection, '{"event":"client-online-location-sync","channel":"presence-online"}');
        app(SendOnlineLocationsFromSocket::class)->handle($event);
        app(SendOnlineLocationsFromSocket::class)->handle($event);
    }
}
