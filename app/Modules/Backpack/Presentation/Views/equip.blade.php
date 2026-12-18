<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Игра") }}</title>
    <style>
        @include('item::partials.upgrade-slot-styles')
        *{
            font-size: 11px;
        }
        html {
            height: 100%;
            overflow-y: auto;
            scrollbar-width: none;
        }
        body {
            height: 100%;
            margin: 0;
            overflow-y: auto;
            -ms-overflow-style: none;
            scrollbar-width: none;
            color: #000;
            font-family: Tahoma;
            font-size: 11px;
        }
        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
        }
        .hero-itm {
            display: block;
            padding: 0;
            width: 60px;
            height: 60px;
            border: 0px;
        }
        td.itm {
            padding: 0px 10px 0px 0px;
            white-space: nowrap;
        }
        img.itm {
            width: 60px;
            height: 60px;
            border: 0px;
            margin: 0px 10px 0px 0px;
            padding: 0px;
            vertical-align: middle;
            border-right: 1px solid #CEBBAA;
        }
        .border {
            background-color: #CEBBAA;
        }
        .t0 {
            background: url({{ asset('img/bg/table-header2.jpg') }}) repeat-x top left;
            background-color: #EDD5C3;
        }
        .t1 {
            background: url({{ asset('img/bg/table-header.jpg') }}) repeat-x top left;
            background-color: #DFBBA3;
        }
        .l0 {
            background-color: #FFF8EA;
        }
        .l1 {
            background-color: #FFFBF5;
        }


        .tbl-shp-sides.ls, .tbl-shp-sides_0.ls {
            background-position: left top;
            background-repeat: repeat-y;
        }
        .tbl-shp-sides.rs, .tbl-shp-sides_0.rs {
            background-position: right top;
            background-repeat: repeat-y;
        }
        .tbl-shp-sml.rt, .tbl-shp-sml_0.rt {
            background-position: 0 -25px;
            height: 22px;
        }
        .tbl-shp-sml.tt, .tbl-shp-sml_0.tt {
            background-position: center -50px;
            background-repeat: repeat-x;
            height: 22px;
        }
        .tbl-shp-sml.lt, .tbl-shp-sml_0.lt {
            background-position: 0 0;
            height: 22px;
        }
        .tbl-shp-sml.lb, .tbl-shp-sml_0.lb {
            background-position: 0 -75px;
        }
        .tbl-shp-sml.bb, .tbl-shp-sml_0.bb {
            background-position: center -125px;
            background-repeat: repeat-x;
            height: 18px;
        }
        .tbl-shp-sml.rb, .tbl-shp-sml_0.rb {
            background-position: 0 -100px;
        }
        .tbl-shp-sml {
            background: url({{ asset('img/bg/tbl-shp-sml.png') }}) no-repeat;
            font-size: 0;
        }
        .tbl-shp-sides {
            background: url({{ asset('img/bg/tbl-shp-sides.png') }}) no-repeat;
            font-size: 0;
        }
        .tbl-usi_bg {
            background-image: url({{ asset('img/bg/tbl-usi_bg.gif') }});
            background-repeat: repeat;
        }



        .regcolor, .regcolor * {
            color: #955c4a;
        }
        .redd, .redd * {
            color: #BA0000 !important;
        }
        .btn_1 {
            color: #461c0b !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }
        .btn_2 {
            color: #ffe9ba !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }
        .item-put-off {
            border: 0;
            font-size: 11px;
            position: absolute;
            padding: 0;
            top: 21px;
            left: 0;
            text-align: center;
            background: url({{ asset('img/bg/backpack/slot_button.png') }}) center center / 100% 100% no-repeat;
            width: 60px;
            height: 13px;
            line-height: 11px;
            text-decoration: none;
            display: none;
            font-weight: 600;
        }
        .item-put-off:hover {
            filter: brightness(1.08);
            text-decoration: none;
            color: #955C4A;
        }
        .item-hero {
            position: relative;
        }
        .item-hero:hover .item-put-off {
            display: block;
        }
        .equip-grid {
            border-collapse: separate;
            border-spacing: 2px;
        }
        .profile-avatar-cell { padding: 4px 7px; vertical-align: middle; }
        .profile-avatar-frame {
            position: relative;
            box-sizing: border-box;
            width: 170px;
            height: 238px;
            margin: 0 auto;
            padding: 5px;
            border: 1px solid #d6b16d;
            background: linear-gradient(135deg, #eed59a 0%, #825526 18%, #3b2415 48%, #9c6a31 78%, #f0d18c 100%);
            box-shadow: 0 2px 7px rgba(45, 24, 10, .55), inset 0 0 0 1px #3b2415;
        }
        .profile-avatar-frame::before {
            position: absolute;
            z-index: 1;
            inset: 3px;
            border: 1px solid rgba(245, 220, 163, .72);
            content: '';
            pointer-events: none;
        }
        .profile-avatar-frame::after {
            position: absolute;
            right: 7px;
            bottom: 7px;
            left: 7px;
            height: 24px;
            background: linear-gradient(180deg, transparent, rgba(29, 17, 10, .82));
            content: '';
            pointer-events: none;
        }
        .profile-avatar-frame__image {
            display: block;
            width: 100%;
            height: 100%;
            background: #302216 url({{ asset('img/bg/bgg2.gif') }}) repeat;
            object-fit: cover;
            object-position: center 20%;
        }
        .artifact-grid {
            display: flex;
            flex-wrap: wrap;
            width: 100%;
            gap: 2px;
        }
        .artifact-grid .item-hero {
            width: 60px;
        }
    </style>

    {!! $playerStatsScript !!}
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('item::partials.socket-styles')
    <link rel="stylesheet" href="{{ asset('css/injury.css') }}?v={{ filemtime(public_path('css/injury.css')) }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/backpack/equip.js')
</head>
<body class="regcolor">
    <div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0; top: 0"></div>
    <div id="equipment-app"></div>
    <script type="application/json" id="equipment-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
