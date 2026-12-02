<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <title>{{ __('Социальный список') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        html, body { height: 100%; margin: 0; color: #000; font-family: Tahoma; font-size: 11px; }
        a, a:link, a:visited, a:active { text-decoration: none; }
        .bg_l { background-image: url(/img/bg/info/bg_l.gif); }
        .grnn { color: #114d01 !important; }
        .redd { color: #8b1a0a !important; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }
        .add-row { display: flex; align-items: center; gap: 8px; padding: 6px 10px 4px; }
        .add-row label { font-weight: bold; white-space: nowrap; }
        .msg-ok { background: #e6f4e6; border: 1px solid #5a9a5a; color: #1a5a1a; padding: 4px 10px; margin: 4px 8px; }
        .msg-err { background: #fde8e8; border: 1px solid #c06060; color: #7a1010; padding: 4px 10px; margin: 4px 8px; }
        td.pending-status { color: #8b6a00; font-style: italic; }
        .b-input input { font-size: 11px; padding-top: 4px; }
        .pnick { font-family: Tahoma; font-size: 11px; font-weight: bold; text-decoration: none; color: #674F3D !important; }
        .user_offline { color: #B09A8B !important; }
        .clan-icon { width: 13px; height: 13px; vertical-align: middle; margin-left: 2px; }
        .clan-tag { font-size: 11px; color: #5B4736; margin-left: 2px; }
        .prv-btn { cursor: pointer; vertical-align: middle; }
        table.fr { border-top: #db9f73 1px solid; border-left: #db9f73 1px solid; border-collapse: separate !important; width: 100%; }
        .fr td, .fr th { height: 15px; padding: 4px 8px; color: #631c0b; border-right: #db9f73 1px solid; border-bottom: #db9f73 1px solid; }
        .fr th { color: #955c4a; font-weight: bold; }
        .online-dot { display:inline-block; width:7px; height:7px; border-radius:50%; background:#2a9a00; margin-right:3px; vertical-align:middle; }
        .offline-dot { display:inline-block; width:7px; height:7px; border-radius:50%; background:#bbb; margin-right:3px; vertical-align:middle; }
        .last-online { color: #999; font-size: 10px; }
    </style>
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('interface::partials.game-translations')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/friends/app.js')
<style>#friends-app { height:100%; }</style>
</head>
<body class="regblk"><div id="friends-app"></div>
<script type="application/json" id="friends-data">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => session('error') ?? session('success'), 'initialError' => session()->has('error')]) !!}</script>
</body></html>
