<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Игра") }}</title>
    <style>
        @include('item::partials.upgrade-frame-styles')
        *{
            font-size: 11px;
        }
        html {
            height: 100%;
        }
        body {
            height: 100%;
            margin: 0;
            color: #000;
            font-family: Tahoma;
            font-size: 11px;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
        }
        .hero-itm {
            padding: 1px;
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
            font-size: 12px;
            position: absolute;
            padding: 0;
            top: 18px;
            left: -5px;
            text-align: center;
            background: url({{ asset('img/bg/backpack/slot_button.png') }}) center center / 100% 100% no-repeat;
            width: 60px;
            height: 13px;
            line-height: 13px;
            text-decoration: none;
            display: none;
        }
        .item-put-off:hover {
            filter: brightness(1.08);
        }
        td.item-hero {
            position: relative
        }
        td.item-hero:hover .item-put-off {
            display: block;
        }
        .p10h, .p10h td {
            padding-left: 10px;
            padding-right: 10px;
        }
        .brd2-all {
            border: 1px solid #DB9F73;
        }
        .w100 {
            width: 100%;
        }
        .p2v, .p2v td {
            padding-top: 2px;
            padding-bottom: 2px;
        }
        .bg_l {
            background-image: url(/img/bg/bg_l.gif);
        }
        .lscroll {
            scrollbar-3dlight-color: #E2D9C3;
            scrollbar-arrow-color: #760000;
            scrollbar-base-color: #FFE2A8;
            scrollbar-darkshadow-color: #4F3224;
            scrollbar-face-color: #FFE2A8;
            scrollbar-highlight-color: #FFFFFF;
            scrollbar-shadow-color: #CF805F;
            scrollbar-track-color: #FFFBD6;
        }
        .backpack-inventory {
            display: flex;
            flex-direction: column;
            gap: 14px;
            min-width: 0;
        }
        .backpack_overflow {
            position: relative;
            z-index: 10;
            min-width: 0;
        }
        .backpack-categories {
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0;
        }
        .bag_section {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }
        .bag-section__heading {
            margin: 0 auto;
        }
        .backpack_list {
            display: grid;
            grid-template-columns: repeat(auto-fill, 70px);
            grid-auto-rows: 70px;
            gap: 0px;
            margin: 0;
            padding: 0;
            min-height: 70px;
            list-style: none;
        }
        .backpack_list::before,
        .backpack_list::after {
            display: none;
        }
        .backpack_list > li {
            height: 71px;
            width: 72px;
            margin: 0;
            float: none;
            position: relative;
        }
        .backpack_list > li.item {
            cursor: pointer;
        }
        .backpack_list li.item::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 2;
            width: 72px;
            height: 71px;
            background: url({{ asset('main/images/user-reward-frame.png') }}) 0 0 no-repeat;
            pointer-events: none;
        }
        .bpdig {
            border: solid 1px #6f4a24 !important;
            background-color: #6e534c !important;
            width: 34px !important;
            height: 12px !important;
            color: #f6d9a6 !important;
            font-weight: bold !important;
            margin: 2px !important;
            text-align: center !important;
            font-size: 10px;
        }
    </style>

    {!! $playerStatsScript !!}
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/lib/Sortable.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('item::partials.socket-styles')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/backpack/bag.js')
</head>
<body class="regcolor">
    <div id="backpack-app"></div>
    <script type="application/json" id="backpack-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
