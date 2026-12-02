<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Игра') }}</title>
    @vite('resources/js/chat/shell.js')
</head>
<body>
@php
    $chatShellData = [
        'hasParty' => $hasParty,
        'hasClan' => $hasClan,
        'csrfToken' => csrf_token(),
        'chatTime' => [
            'mode' => $gameSettings['chat_time_mode'],
            'timezone' => $gameSettings['chat_timezone'],
        ],
        'urls' => [
            'chatText' => route('chat.text'),
            'chatLog' => route('chat.log'),
            'chatAction' => route('chat.action'),
            'partyAvailability' => route('chat.party-availability'),
            'settingsUpdate' => route('settings.update'),
            'who' => [
                'online' => route('who'),
                'party' => route('who.party'),
                'friends' => route('who.friends'),
                'clan' => route('who.clan'),
                'referrals' => route('who.referrals'),
            ],
        ],
        'labels' => [
            'channels' => __('Каналы чата'),
            'main' => __('Основной'),
            'location' => __('Местность'),
            'trade' => __('Торговый'),
            'clan' => __('Клан'),
            'party' => __('Группа'),
            'private' => __('Личные'),
            'fightLog' => __('Лог боя'),
            'whoLocation' => __('Локация'),
            'locationTitle' => __('Список персонажей на локации'),
            'friends' => __('Друзья'),
            'friendsTitle' => __('Список друзей'),
            'clanTitle' => __('Участники клана'),
            'referrals' => __('Рефералы'),
            'referralsTitle' => __('Приглашённые игроки'),
        ],
    ];
@endphp
<div id="chat-shell-app"></div>
<script id="chat-shell-data" type="application/json">{!! \Illuminate\Support\Js::encode($chatShellData) !!}</script>
</body>
</html>
