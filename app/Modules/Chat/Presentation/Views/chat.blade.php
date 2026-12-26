<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <title>{{ __('Чат') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('js/player-notifications.js') }}?v={{ filemtime(public_path('js/player-notifications.js')) }}"></script>
    <script src="{{ asset('js/player_menu.js') }}?v={{ filemtime(public_path('js/player_menu.js')) }}"></script>
    @vite('resources/js/chat/feed.js')
</head>
<body>
@php
    $chatFeedData = [
        'channel' => $channel->value,
        'internalLinkHosts' => \App\Modules\Chat\Application\Services\MapLinkTitle::hosts(),
        'messages' => $messages,
        'userId' => (int) auth()->id(),
        'csrfToken' => csrf_token(),
        'ignoredUserIds' => array_map('intval', $ignoredUserIds),
        'activeWorldEvents' => $activeWorldEvents ?? [],
        'realtime' => $realtime,
        'urls' => [
            'messages' => route('chat.messages'),
            'worldEvents' => route('chat.world-events'),
            'eventsPage' => route('events', ['mode' => 'events']),
            'notificationsPending' => route('player.notifications'),
            'notificationsAcknowledge' => route('player.notifications.acknowledge'),
            'clanInfoBase' => url('/clan-info').'/',
            'userInfoBase' => url('/info/u').'/',
            'friendsAdd' => route('friends.add'),
            'ignoreAdd' => route('chat.ignore.add'),
            'ignoreRemoveBase' => url('/chat/ignore').'/',
            'tradeInvite' => route('player-trade.invite', ['user' => ':user_id']),
        ],
    ];
@endphp
<div id="world-event-widget-app"></div>
<div id="chat-feed-app"></div>
<script id="chat-feed-data" type="application/json">{!! \Illuminate\Support\Js::encode($chatFeedData) !!}</script>
</body>
</html>
