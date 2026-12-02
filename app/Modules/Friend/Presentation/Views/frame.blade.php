<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Друзья</title>
    <style>
        html { height: 100%; width: 100%; }
        body { height: 100%; margin: 0; background-color: #ffe4aa; color: #000; font-family: Tahoma; font-size: 12px; }
        .info { margin-bottom: 2px; color: #554848; }
        .pnick { font-family: Tahoma; font-size: 11px; font-weight: bold; text-decoration: none; color: #674F3D; }
        .time { font-size: 11px; }
        a { color: #000; }
        a:hover { color: #000; }
        .lgb { background-image: url({{ asset('img/bg/lgb.gif') }}); background-repeat: repeat; }
        .lgb-left { background-image: url({{ asset('img/icon/lgb-left.gif') }}); background-repeat: repeat-y; width: 14px; }
        .lgb-right { background-image: url({{ asset('img/icon/lgb-right.gif') }}); background-repeat: repeat-y; width: 15px; }
        .tbl-main_separator-v { background-image: url({{ asset('img/bg/separator_v.gif') }}); background-repeat: repeat-y; width: 3px; }
        .user_offline { color: #B09A8B !important; }
        .clan-icon { width: 13px; height: 13px; vertical-align: middle; margin-left: 2px; }
        .clan-tag { font-size: 11px; color: #5B4736; margin-left: 2px; }
        .prv-btn { cursor: pointer; vertical-align: middle; }
        .redd { color: #BA0000; font-weight: bold; }

        /* Кнопка чата, как на проде: левая кромка | центр | правая кромка */
        .cht-btn { background: url({{ asset('img/bg/chat/cht-btn-center.png') }}) right top repeat-x; font-size: 11px; }
        .cht-btn-left { background: url({{ asset('data/img/cht-btn-left.png') }}) left top no-repeat; }
        .cht-btn-right { background: url({{ asset('img/bg/chat/cht-btn-right.png') }}) right top no-repeat; }
        .cht-btn-parent { display: inline-block; margin: 0; color: #5b4736 !important; cursor: pointer; font-weight: bold; text-decoration: none; }
        .cht-btn-parent .cht-btn-right { display: inline-block; }
        .cht-btn-parent .cht-btn { display: inline-block; margin: 0 13px; padding: 8px 5px 9px; }
    </style>
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('interface::partials.game-translations')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/friends/frame.js')
<style>#friends-frame-app { height:100%; }</style>
</head>
<body><div id="friends-frame-app"></div>
<script type="application/json" id="friends-frame-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body></html>
