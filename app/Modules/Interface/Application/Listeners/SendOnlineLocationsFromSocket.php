<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\Listeners;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Interface\Application\Services\OnlineLocationScope;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Reverb\Events\MessageReceived;
use Laravel\Reverb\Protocols\Pusher\Contracts\ChannelManager;
use Laravel\Reverb\Protocols\Pusher\MetricsHandler;
use Laravel\Reverb\ServerProviderManager;

final readonly class SendOnlineLocationsFromSocket
{
    public function __construct(
        private ChannelManager $channels,
        private OnlineLocationScope $scope,
    ) {}

    public function handle(MessageReceived $event): void
    {
        $payload = json_decode($event->message, true);
        if (($payload['event'] ?? null) !== 'client-online-location-sync' || ($payload['channel'] ?? null) !== 'presence-online') {
            return;
        }

        $connection = $event->connection;
        $presence = $this->channels->for($connection->app())->find('presence-online');
        if (! $presence?->subscribed($connection)) {
            return;
        }

        RateLimiter::attempt('online-location-sync:'.$connection->id(), 1, function () use ($connection, $presence): void {
            $send = function (array $data) use ($connection, $presence): void {
                if (! $presence->subscribed($connection)) {
                    return;
                }

                $members = $data['presence']['ids'] ?? [];
                $users = User::without('player')->with(['currentLocation:id,dungeon_id', 'player:id,user_id,lvl'])->whereIn('id', $members)->get();
                $dungeonUsers = $users->filter(static fn (User $user): bool => $user->currentLocation?->dungeon_id !== null);
                $sessions = $dungeonUsers->isEmpty()
                    ? collect()
                    : DungeonSession::query()->whereIn('user_id', $dungeonUsers->modelKeys())->get()->keyBy('user_id');

                $locations = $users->map(fn (User $user): array => [
                    'user_id' => (int) $user->id,
                    'lvl' => (int) ($user->player?->lvl ?? 0),
                    'location_id' => (int) $user->location_id,
                    'location_scope' => $user->currentLocation?->dungeon_id === null
                        ? 'world'
                        : $this->scope->forDungeonSession($sessions->get($user->id)),
                ])->values();

                $connection->send(json_encode([
                    'event' => 'online.locations.snapshot',
                    'channel' => 'presence-online',
                    'data' => ['locations' => $locations],
                ], JSON_THROW_ON_ERROR));
            };

            if (app(ServerProviderManager::class)->subscribesToEvents()) {
                app(MetricsHandler::class)->gather($connection->app(), 'presence_data', ['channel' => $presence->name()])
                    ->catch(fn () => $presence->data())
                    ->then($send);
            } else {
                $send($presence->data());
            }
        }, decaySeconds: 3);
    }
}
