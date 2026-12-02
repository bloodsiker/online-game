<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['name'] }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        html, body { min-height: 100%; margin: 0; font-family: Tahoma, Arial, sans-serif; font-size: 11px; color: #000; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .tbl-usi_bg { background: url('/img/bg/tbl-usi_bg.gif') repeat; }
        .brd2-all { border: 1px solid #db9f73; }
        .bg_l { background-image: url('/img/bg/info/bg_l.gif'); }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .pointer, .pointer input { cursor: pointer; }

        .craft-summary { margin-bottom: 10px; }
        .craft-hint { margin: 0 0 10px; color: #49382d; text-align: center; }
        .upgrade-icon { display: inline-block; width: 60px; height: 60px; padding: 5px 6px 6px; background: url('/main/images/user-reward-frame.png') no-repeat; cursor: pointer; }
        .upgrade-icon img { width: 60px; height: 60px; object-fit: contain; }
        .req-ok { color: #247327 !important; font-weight: bold; }
        .req-fail { color: #a02020 !important; font-weight: bold; }
        .butt1.pointer.disabled { cursor: default; opacity: .5; }
        .butt1.pointer.disabled input { cursor: default; }
        .message { display: inline-block; margin: 0 0 8px; padding: 4px 8px; border: 1px solid #8d2616; color: #8d2616; font-weight: bold; }
        .message.ok { border-color: #247327; color: #247327; }
        .empty-list { padding: 25px; color: #49382d; font-size: 12px; text-align: center; }
        .craft-container { width: 100%; table-layout: fixed; border-spacing: 0; }
        .craft-container .common-inner-block-tl { background: url('/main/images/common-inner-block-tl.png') no-repeat; }
        .craft-container .common-inner-block-tr { background: url('/main/images/common-inner-block-tr.png') no-repeat; }
        .craft-container .common-inner-block-bl { background: url('/main/images/common-inner-block-bl.png') no-repeat; }
        .craft-container .common-inner-block-br { background: url('/main/images/common-inner-block-br.png') no-repeat; }
        .craft-container .common-inner-block-t { background: url('/main/images/common-inner-block-t.png') repeat-x; }
        .craft-container .common-inner-block-b { background: url('/main/images/common-inner-block-b.png') repeat-x; }
        .craft-container .common-inner-block-l { background: url('/main/images/common-inner-block-l.png') repeat-y; }
        .craft-container .common-inner-block-r { background: url('/main/images/common-inner-block-r.png') repeat-y; }
        .craft-container .common-inner-block-bg { background: url('/img/bg/bg_l.gif') repeat; padding: 3px; vertical-align: top; }

        .grimoire { width: 100%; table-layout: fixed; border-spacing: 0; margin-bottom: 12px; }
        .grimoire .gp-frame-tl, .grimoire .gp-frame-tr, .grimoire .gp-frame-bl, .grimoire .gp-frame-br { background: url('/img/bg/common-corners.png') no-repeat; font-size: 0; line-height: 0; }
        .grimoire .gp-frame-t, .grimoire .gp-frame-b { background: url('/img/bg/common-tb.png') repeat-x; font-size: 0; line-height: 0; }
        .grimoire .gp-frame-l, .grimoire .gp-frame-r { background: url('/img/bg/common-lr.png') repeat-y; font-size: 0; line-height: 0; }
        .grimoire .gp-frame-tl, .grimoire .gp-frame-t, .grimoire .gp-frame-l { background-position: 0 0; }
        .grimoire .gp-frame-tr, .grimoire .gp-frame-r { background-position: 100% 0; }
        .grimoire .gp-frame-bl, .grimoire .gp-frame-b { background-position: 0 100%; }
        .grimoire .gp-frame-br { background-position: 100% 100%; }
        .grimoire .gp-frame-bg { background: url('/img/bg/common-bg.png') repeat; padding: 10px; }

        .grimoire__title { margin: 0 0 14px; font-size: 13px; font-weight: bold; text-align: center; }
        .grimoire__row { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: 14px; }
        .grimoire__operand { flex: 0 0 92px; width: 92px; min-height: 92px; text-align: center; }
        .grimoire__count { display: block; margin-top: 4px; font-weight: bold; white-space: nowrap; }
        .grimoire__symbol { flex: 0 0 auto; align-self: flex-start; display: flex; align-items: center; height: 71px; color: #8d2616; font-size: 25px; font-weight: bold; }
        .grimoire__skill-icon { text-decoration: none; }
        .grimoire__skill-glyph { display: flex; align-items: center; justify-content: center; width: 60px; height: 60px; border-radius: 4px; font-size: 30px; line-height: 1; }
        .grimoire__skill { flex: 1 1 260px; min-width: 240px; max-width: 420px; text-align: left; }
        .grimoire__skill-name { font-size: 12px; font-weight: bold; }
        .grimoire__skill-name a { text-decoration: none; }
        .grimoire__badges { display: flex; flex-wrap: wrap; gap: 5px; margin: 5px 0 6px; }
        .skill-type-badge { padding: 2px 6px; border: 1px solid rgba(0,0,0,.2); border-radius: 8px; font-size: 10px; font-weight: bold; }
        .badge-buff { background: #2a6e1a; color: #d4f5c8; }
        .badge-heal { background: #1a5e6e; color: #c8f0f5; }
        .badge-attack { background: #6e1a1a; color: #f5c8c8; }
        .badge-debuff { background: #4a1a6e; color: #e0c8f5; }
        .badge-utility { background: #5a4a1a; color: #f5ebc8; }
        .badge-mana { background: #1f3f7a; color: #cfe0ff; }
        .grimoire__lines { color: #553e20; line-height: 16px; }
        .grimoire__lines b { color: #49382d; }
        .grimoire__desc { margin-top: 4px; color: #6b513a; font-style: italic; }
        .grimoire__reqs { flex: 0 0 190px; width: 190px; padding: 5px; box-sizing: border-box; text-align: left; background: url('/img/bg/tbl-usi_bg.gif') repeat; border: 2px solid #e3b360; border-radius: 5px; line-height: 16px; }
        .grimoire__reqs-title { color: #553e20; font-weight: bold; text-align: center; }
        .grimoire__req { display: flex; justify-content: space-between; gap: 6px; }
        .grimoire__action { flex: 0 0 auto; min-width: 120px; min-height: 92px; display: flex; align-items: center; justify-content: center; text-align: center; }
        .grimoire__learned { display: inline-flex; align-items: center; gap: 5px; padding: 7px 14px; color: #1e5e1e; font-weight: bold; background: #e3f3d9; border: 1px solid #7fa865; border-radius: 14px; box-shadow: inset 0 0 0 1px rgba(255,255,255,.5); }
        .grimoire__learned::before { content: '✓'; display: inline-flex; align-items: center; justify-content: center; width: 15px; height: 15px; color: #fff; font-size: 10px; font-weight: bold; background: #4c8f2f; border-radius: 50%; }
    </style>
@include('interface::partials.game-translations')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/mage-trainer/app.js')
</head>
<body>
<div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
<div id="mage-trainer-app"></div>
<script type="application/json" id="mage-trainer-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
{!! $playerStatsScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body></html>
