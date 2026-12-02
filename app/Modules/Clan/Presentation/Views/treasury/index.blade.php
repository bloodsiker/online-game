<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/clan-structures/app.js')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Казна клана') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        * { font-family: Tahoma, Geneva, sans-serif; font-size: 12px; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .brd2-all { border: 1px solid #db9f73; }
        .brd2-top { border-top: 1px solid #db9f73; }
        .brd2, .brd2 td { border: 1px solid #db9f73; }
        .w100 { width: 100%; }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .bg_l { background-image: url(/img/bg/bg_l.gif); }
        .p6h, .p6h td { padding-left: 6px; padding-right: 6px; }
        .pointer, .pointer input { cursor: pointer; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .action-deposit  { color: #2a7a2a; font-weight: bold; }
        .action-withdraw { color: #a02020; font-weight: bold; }
        .pg, .pg td { color: #8D2616; height: 17px; text-align: center; vertical-align: middle; padding-left: 1px; padding-right: 1px; }
        .pg-act { margin: 1px; text-align: center; background: url({{ asset('img/bg/pg-act.gif') }}) no-repeat center center; height: 17px; width: 17px; }
        .pg-inact { margin: 1px; text-align: center; background: url({{ asset('img/bg/pg-inact.gif') }}) no-repeat center center; height: 17px; width: 17px; }
        .pg-act_lnk { color: #FFF3D2 !important; font-size: 9px; font-weight: bold; }
        .pg-inact_lnk { color: #C50000 !important; font-size: 9px; font-weight: bold; }
        .money-input { width: 100px; border: 1px solid #b08060; padding: 2px 4px; background: #FFE7C5; }
        .money-input::-webkit-outer-spin-button,
        .money-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .money-input[type=number] { -moz-appearance: textfield; }
    </style>
</head>
<body leftmargin="0" rightmargin="0"><div id="clan-structure-app" style="display:contents"></div>
<script type="application/json" id="clan-structure-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>

</body></html>
