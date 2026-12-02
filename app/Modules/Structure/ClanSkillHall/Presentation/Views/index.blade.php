<!DOCTYPE html>
<html lang="ru">
<head>
    @include('partials.image-tabs-fix')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/clan-structures/app.js')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $hall->name }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        html, body { height: 100%; margin: 0; font-family: Tahoma, Arial, sans-serif; font-size: 11px; color: #000; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .tbl-usi_bg { background: url(/img/bg/tbl-usi_bg.gif) repeat; }
        .tbl-shp-sml { background: url(/img/bg/tbl-shp-sml.png) no-repeat; font-size: 0; }
        .tbl-shp-sml.lt { background-position: 0 0; height: 22px; }
        .tbl-shp-sml.rt { background-position: 0 -25px; height: 22px; }
        .tbl-shp-sml.tt { background-position: center -50px; background-repeat: repeat-x; height: 22px; }
        .tbl-shp-sml.lb { background-position: 0 -75px; }
        .tbl-shp-sml.rb { background-position: 0 -100px; }
        .tbl-shp-sml.bb { background-position: center -125px; background-repeat: repeat-x; height: 18px; }
        .tbl-shp-sides { background: url(/img/bg/tbl-shp-sides.png) no-repeat; font-size: 0; }
        .tbl-shp-sides.ls { background-position: left top; background-repeat: repeat-y; }
        .tbl-shp-sides.rs { background-position: right top; background-repeat: repeat-y; }
        .tbl-usi_label-center { background: url(/img/bg/info/tbl-usi_label-center.gif) repeat-x; height: 19px; color: #FCF5B7; font-weight: bold; font-size: 11px; padding: 0 10px 3px; }
        .brd2-all { border: 1px solid #DB9F73; }
        .brd2-top { border-top: 1px solid #DB9F73; }
        .brd2-bt { border-bottom: 1px solid #DB9F73; }
        .bg_l { background-image: url(/img/bg/info/bg_l.gif); }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .skill-grid { margin: -6px; font-size: 0; text-align: center; }
        .skill-card { display: inline-block; vertical-align: top; width: 250px; min-height: 310px; margin: 6px; padding: 8px; box-sizing: border-box; font-size: 11px; text-align: center; background: url(/img/bg/bgg.gif) repeat; border-radius: 5px; box-shadow: 0 0 3px rgba(0,0,0,.9); }
        .skill-title { min-height: 30px; color: #7a3010; font-size: 13px; font-weight: bold; }
        .skill-level { display: block; margin-top: 2px; color: #8D2616; font-weight: bold; }
        .skill-icon { display: inline-block; width: 60px; height: 60px; margin: 7px auto 5px; padding: 5px 6px 6px; background: url(/main/images/user-reward-frame.png) no-repeat; }
        .skill-icon img { width: 60px; height: 60px; object-fit: cover; }
        .skill-desc { min-height: 46px; margin: 5px 0 8px; color: #49382d; line-height: 15px; }
        .skill-requirements { min-height: 86px; padding: 5px; box-sizing: border-box; text-align: left; background: url(/img/bg/tbl-usi_bg.gif) repeat; border: 2px solid #e3b360; border-radius: 5px; line-height: 16px; }
        .req-title { color: #553e20; font-weight: bold; text-align: center; }
        .requirement-items { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px; margin-top: 4px; }
        .requirement-item { width: 42px; text-align: center; line-height: 12px; }
        .requirement-item img { width: 36px; height: 36px; object-fit: cover; border: 1px solid #9a713e; vertical-align: middle; }
        .requirement-count { display: block; margin-top: 1px; font-size: 10px; white-space: nowrap; }
        .req-ok { color: #247327; font-weight: bold; }
        .req-fail { color: #a02020; font-weight: bold; }
        .skill-effect { min-height: 20px; margin: 3px 0; color: #1a4d8a; font-weight: bold; }
        .skill-kind { display: table; margin: 2px auto 4px; padding: 1px 5px; border-radius: 3px; font-weight: bold; }
        .skill-kind.passive { color: #1a4d8a; background: #dceafb; border: 1px solid #92afd0; }
        .skill-kind.active { color: #8D2616; background: #f7e0d2; border: 1px solid #d5a17e; }
        .message { display: inline-block; margin: 0 0 8px; padding: 4px 8px; border: 1px solid; font-weight: bold; }
        .message.success { color: #247327; border-color: #247327; }
        .message.error { color: #a02020; border-color: #a02020; }
        #skill_effect_alt .aa-table { border-radius: 30px 30px 0 0; box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, .2); font-size: 11px; }
        #skill_effect_alt .aa-tl { background: url(/img/bg/item_info/tbl-pop_corner-top-left.gif) no-repeat; width: 14px; height: 24px; }
        #skill_effect_alt .aa-t { background: url(/img/bg/item_info/tbl-pop_top.gif); height: 24px; }
        #skill_effect_alt .aa-tr { background: url(/img/bg/item_info/tbl-pop_corner-top-right.gif) no-repeat; width: 14px; height: 24px; }
        #skill_effect_alt .aa-l { background: url(/img/bg/item_info/tbl-pop_left.gif) repeat-y; width: 14px; }
        #skill_effect_alt .aa-r { background: url(/img/bg/item_info/tbl-pop_right.gif) repeat-y; width: 14px; }
        #skill_effect_alt .aa-bl { background: url(/img/bg/item_info/tbl-pop_corner-bottom-left.gif) no-repeat; width: 14px; height: 5px; }
        #skill_effect_alt .aa-b { background: url(/img/bg/item_info/tbl-pop_bottom.gif) repeat-x; height: 5px; }
        #skill_effect_alt .aa-br { background: url(/img/bg/item_info/tbl-pop_corner-bottom-right.gif) no-repeat; width: 14px; height: 5px; }
        #skill_effect_alt .skill_list td { padding: 0 7px; }
        #skill_effect_alt .list_dark { background-color: #F4BB8A; }
    </style>
@include('interface::partials.game-translations')
</head>
<body leftmargin="0" rightmargin="0"><div id="clan-structure-app" style="display:contents"></div>
<script type="application/json" id="clan-structure-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
<div id="skill_effect_alt" style="width:300px;display:none;position:fixed;z-index:10000002;left:0;top:0"></div>
<div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
<script src="{{ asset('js/monster_ability_tooltip.js') }}?v={{ filemtime(public_path('js/monster_ability_tooltip.js')) }}"></script>
</body></html>
