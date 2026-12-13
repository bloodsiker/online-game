<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Игра') }}</title>
    <script src="{{ asset('js/player_menu.js') }}?v={{ filemtime(public_path('js/player_menu.js')) }}"></script>
    @vite('resources/js/who/app.js')
    <style>
        html {
            height: 100%;
            width: 100%;
            /* Видимая прокрутка: при длинном списке игроков (macOS прячет overlay-скроллбар). */
            --scrollbar-thumb: #a47d55;
            --scrollbar-track: #f3d79c;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
        }
        @supports not (scrollbar-color: auto) {
            html::-webkit-scrollbar {
                width: 8px;
            }
            html::-webkit-scrollbar-thumb {
                background: var(--scrollbar-thumb);
                border-radius: 4px;
            }
            html::-webkit-scrollbar-track {
                background: var(--scrollbar-track);
            }
        }
        body {
            height: 100%;
            margin: 0;
            background-color: #ffe4aa;
            color: #000;
            font-family: Tahoma;
            font-size: 12px;
        }
        #who-app {
            block-size: 100%;
        }
        .info-area {
            width: 100%;
            height: 100%;
            position: relative;
            padding: 2px;
        }
        .info {
            margin-bottom: 2px;
            color: #554848 !important;
        }
        /* Отступ под фиксированной нижней строкой, чтобы она не закрывала последнего игрока. */
        #online-users {
            box-sizing: border-box;
            padding-bottom: 24px;
        }
        .rep-divider {
            position: relative;
            width: 88%;
            height: 11px;
            margin: 7px auto 5px;
        }
        .rep-divider::before {
            position: absolute;
            top: 5px;
            right: 0;
            left: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #9a704f 18%, #9a704f 82%, transparent);
            content: '';
        }
        .rep-divider::after {
            position: absolute;
            top: 2px;
            left: 50%;
            width: 7px;
            height: 7px;
            border: 1px solid #895936;
            background: #d4aa70;
            content: '';
            transform: translateX(-50%) rotate(45deg);
        }
        .pnick {
            font-family: Tahoma;
            font-size: 11px;
            font-weight: bold;
            text-decoration: none;
            color: #674F3D !important;
        }
        .time {
            font-size: 11px;
        }
        a {
            color: #000;
        }
        a.n {
            text-decoration: none;
        }
        a:hover{
            color: #000
        }
        .lgb {
            background-image: url({{ asset('img/bg/lgb.gif') }});
            background-repeat: repeat;
        }
        .lgb-left {
            background-image: url({{ asset('img/icon/lgb-left.gif') }});
            background-repeat: repeat-y;
            width: 14px;
        }
        .lgb-right {
            background-image: url({{ asset('img/icon/lgb-right.gif') }});
            background-repeat: repeat-y;
            width: 15px;
        }

        .tbl-main_separator-v {
            background-image: url({{ asset('img/bg/separator_v.gif') }});
            background-repeat: repeat-y;
            width: 3px;
        }
        .user_offline {
            color: #B09A8B!important;
        }
        .clan-icon {
            width: 13px;
            height: 13px;
            vertical-align: middle;
            margin-right: 3px;
        }
        .clan-tag {
            font-size: 11px;
            color: #5B4736;
            margin-left: 2px;
            margin-right: 3px;
        }
        .info-icon-link {
            margin-left: 3px;
        }
        /* Иконка инфо по центру строки игрока, как значки статусов рядом. */
        .info-icon-link img {
            vertical-align: middle;
        }
        .player-status-icon {
            margin-left: 3px;
            vertical-align: middle;
        }
        .afk-icon { cursor: help; }
        .who-counter { margin: 0; color: green; font-size: inherit; font-weight: bold; text-align: center; }
        #location-users { margin-top: 12px; }
        .who-footer {
            position: fixed;
            bottom: 0;
            inset-inline: 0;
            z-index: 2;
            height: 18px;
            box-sizing: border-box;
            padding-left: 14px;
            color: #422a17;
            background: url('{{ asset('img/bg/tbl-main_users-bottom.gif') }}') repeat-x;
        }
        .prv-btn {
            display: inline-block;
            margin-inline: 3px;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
            vertical-align: middle;
        }

    </style>
</head>
<body>
@php
    $whoData = [
        'locationUsers' => $page->onlineOnLocation,
        'onlineUsers' => $page->onlineInGame,
        'viewerLocationId' => $viewerLocationId,
        'viewerId' => (int) auth()->id(),
        'chatTime' => ['mode' => $gameSettings['chat_time_mode'], 'timezone' => $gameSettings['chat_timezone']],
        'ignoredIds' => array_map('intval', $ignoredUserIds),
        'urls' => [
            'refresh' => route('who'),
            'friendsAdd' => route('friends.add'),
            'ignoreAdd' => route('chat.ignore.add'),
            'ignoreRemoveBase' => url('/chat/ignore').'/',
            'infoBase' => url('/info/u').'/',
            'clanInfoBase' => url('/clan-info').'/',
            'tradeInvite' => route('player-trade.invite', ['user' => ':user_id']),
        ],
        'icons' => [
            'spacer' => asset('img/icon/d.gif'),
            'private' => asset('img/icon/users-arrow.gif'),
            'info' => asset('main/images/player_info.gif'),
            'mute' => asset('img/icon/gag.gif'),
            'afk' => asset('img/icon/afk.png'),
            'detention' => asset('img/icon/punishment.gif'),
            'injury' => asset('img/icon/injury.gif'),
        ],
    ];
@endphp
<div id="who-app"></div>
<script id="who-data" type="application/json">{!! \Illuminate\Support\Js::encode($whoData) !!}</script>
</body>
</html>
