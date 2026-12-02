<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Группа</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        .grnn, .grnn * { color: #114d01 !important; }
        html { height: 100%; width: 100%; }
        body { height: 100%; margin: 0; background-color: #ffe4aa; color: #64523A; font-family: Tahoma; font-size: 11px; }
        a { color: #000; text-decoration: none; }
        a:hover { color: #353434; }
        .lgb { background-image: url({{ asset('img/bg/lgb.gif') }}); background-repeat: repeat; }
        .lgb-left { background-image: url({{ asset('img/icon/lgb-left.gif') }}); background-repeat: repeat-y; width: 14px; }
        .lgb-right { background-image: url({{ asset('img/icon/lgb-right.gif') }}); background-repeat: repeat-y; width: 15px; }
        .pnick { font-family: Tahoma; font-size: 11px; font-weight: bold; text-decoration: none; color: #674F3D; cursor: pointer; }
        .redd { color: #BA0000; font-weight: bold; }
        .brdtb { border-top: 1px solid #B28D70; border-bottom: 1px solid #B28D70; }
        .rules { margin-top: 8px; line-height: 1.5; color: #64523A; }
        .member-row { padding: 2px 2px; }
        .clan-icon { width: 13px; height: 13px; vertical-align: middle; margin-right: 3px; }
        .clan-tag { font-size: 11px; color: #5B4736; margin-right: 3px; }
        .kick-link { color: #8a0108; font-weight: bold; cursor: pointer; text-decoration: none; }
        .msg-success { color: #2a7a2a; font-weight: bold; padding: 4px 0; }
        .msg-error { color: #a00000; font-weight: bold; padding: 4px 0; }
        /* Фигурная плашка-заголовок, как на проде */
        .curly_label_c { background: url({{ asset('main/images/tbl-aft_label-center.gif') }}) repeat-x; height: 18px; }
        /* Поле ввода ника, как на проде */
        .party_sel { width: 132px; border: solid 1px #B28D70; background-color: #FFFECE; font-weight: bold; font-size: 11px; }
        form { margin: 0; }
    </style>
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('interface::partials.game-translations')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/party/app.js')
<style>#party-app { height: 100%; }</style>
</head>
<body><div id="party-app"></div>
<script type="application/json" id="party-data">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => session('party_error') ?? session('party_success')]) !!}</script>
</body></html>
