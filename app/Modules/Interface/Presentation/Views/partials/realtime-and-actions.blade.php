{{-- Переходы, синхронизация состояния игрока и онлайна (Echo), очередь действий и атак — код в public/js/game-realtime.js. --}}
<script>
    window.gameRealtimeConfig = @js([
        'moveRoutes' => collect(['up', 'down', 'north', 'west', 'east', 'south'])
            ->mapWithKeys(fn (string $direction): array => [$direction => route('move-to', ['direction' => $direction])]),
        'userId' => (int) (auth()->id() ?? 0),
        'hasUnreadMail' => (bool) ($hasUnreadMail ?? false),
        'playerId' => (int) (auth()->user()?->player_id ?? 0),
        'playerHeartbeatUrl' => route('player.heartbeat', [], false),
        'locationId' => (int) (auth()->user()?->location_id ?? 0),
        'mapsUrl' => route('maps'),
        'userInfoBase' => url('/info/u'),
        'attackUrlTemplate' => route('fight.attack', ['id' => ':id', 'monsterId' => ':monsterId', 'action' => ':action']),
    ]);
</script>
@include('partials.game-timers')
<script src="{{ asset('js/game-realtime.js') }}?v={{ filemtime(public_path('js/game-realtime.js')) }}"></script>
