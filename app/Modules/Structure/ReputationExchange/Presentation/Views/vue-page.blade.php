<!DOCTYPE html>
<html lang="ru">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Игра</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        * { font-family: Tahoma, Geneva, sans-serif; font-size: 11px; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .brd2-all { border: 1px solid #db9f73; }
        .w100 { width: 100%; }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p6v, .p6v td { padding-top: 6px; padding-bottom: 6px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .bg_l { background-image: url(/img/bg/bg_l.gif); }
        .redd, .redd * { color: #ba0000 !important; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .tbl-shp-sml { background: url({{ asset('img/bg/tbl-shp-sml.png') }}) no-repeat; font-size: 0; }
        .tbl-shp-sml.lt { background-position: 0 0; height: 22px; }
        .tbl-shp-sml.tt { background-position: center -50px; background-repeat: repeat-x; height: 22px; }
        .tbl-shp-sml.rt { background-position: 0 -25px; height: 22px; }
        .tbl-shp-sml.lb { background-position: 0 -75px; }
        .tbl-shp-sml.bb { background-position: center -125px; background-repeat: repeat-x; height: 18px; }
        .tbl-shp-sml.rb { background-position: 0 -100px; }
        .tbl-shp-sides { background: url({{ asset('img/bg/tbl-shp-sides.png') }}) no-repeat; font-size: 0; }
        .tbl-shp-sides.ls { background-position: left top; background-repeat: repeat-y; }
        .tbl-shp-sides.rs { background-position: right top; background-repeat: repeat-y; }
        .tbl-usi_bg { background-image: url({{ asset('img/bg/tbl-usi_bg.gif') }}); background-repeat: repeat; }
        .reputation-top-tabs > tbody { display: block; }
        .reputation-top-tabs > tbody > tr { display: flex; align-items: flex-start; }
        .reputation-top-tabs > tbody > tr > td { display: block; flex: 0 0 auto; width: auto; white-space: nowrap; }
        .reputation-top-tabs > tbody > tr > td.reputation-top-tabs__spacer { flex: 1 1 auto; }
        .reputation-top-tabs img { display: block; }
        .reputation-top-tabs > tbody > tr > td:has(> a) { box-sizing: border-box; height: 21px; padding: 3px 2px 4px !important; line-height: 14px; }
        .reputation-top-tabs > tbody > tr > td > a { display: block; line-height: 14px; text-decoration: none; }
        .reputation-top-tabs br { display: none; }
        .relic-frame { box-sizing: content-box; width: 60px; height: 60px; padding: 5px 6px 6px; background: url({{ asset('main/images/user-reward-frame.png') }}) 0 0 no-repeat; }
        .relic-img { display: block; width: 60px; height: 60px; object-fit: contain; cursor: pointer; }
        .relic-name { color: #006699; font-weight: 700; cursor: pointer; text-decoration: underline; }
        .relic-badge { font-weight: 700; padding: 1px 5px; border-radius: 3px; color: #fff; font-size: 10px; }
        .relic-badge.active { background: #489200; }
        .relic-badge.inactive { background: #999; }
        .cart-amount-sell-price input { width: 40px; padding: 4px 4px; text-align: center; }
        .cart-amount-sell-price.disabled, .relic-exchange-btn.disabled { opacity: .45; }
        .pointer, .pointer input { cursor: pointer; }
        .rep-progress-bar--small { display: inline-block; position: relative; width: 220px; height: 17px; margin-left: 7px; vertical-align: middle; }
        .rep-progress-bar--small .rep-progress-bar__bg { position: absolute; inset: 0 3px; height: 17px; overflow: hidden; background: url('{{ asset('img/bg/progress-bar.png') }}') 0 -51px repeat-x; }
        .rep-progress-bar--small .rep-progress-bar__fill { height: 17px; background: url('{{ asset('img/bg/progress-bar.png') }}') 0 -68px repeat-x; }
        .rep-progress-bar--small .rep-progress-bar__border { position: absolute; inset: 0; pointer-events: none; }
        .rep-progress-bar--small .rep-progress-bar__border-left, .rep-progress-bar--small .rep-progress-bar__border-right, .rep-progress-bar--small .rep-progress-bar__border-center { position: absolute; top: 0; height: 17px; background: url('{{ asset('img/bg/progress-bar.png') }}') no-repeat; }
        .rep-progress-bar--small .rep-progress-bar__border-left { left: 0; width: 20px; background-position: 0 -17px; }
        .rep-progress-bar--small .rep-progress-bar__border-right { right: 0; width: 20px; background-position: 0 -34px; }
        .rep-progress-bar--small .rep-progress-bar__border-center { left: 20px; right: 20px; background-position: 0 0; background-repeat: repeat-x; }
        .rep-progress-bar--small .rep-progress-bar__text { position: absolute; inset: 0; color: #fff; font-size: 10px; font-weight: bold; line-height: 17px; text-align: center; text-shadow: 0 1px 2px #402211; pointer-events: none; }
        .gamble-resource-row { cursor: pointer; }
        .gamble-modal { width: 600px; max-width: calc(100vw - 24px); max-height: calc(100vh - 24px); margin: auto; padding: 0; border: 0; background: transparent; color: #461c0b; }
        .gamble-modal::backdrop { background: rgba(0, 0, 0, .45); }
        .gamble-modal .popup_global_container { width: 100%; }
        .gamble-modal .popup_global_content { padding: 10px 18px; max-height: calc(100vh - 120px); overflow-y: auto; text-align: center; }
        .gamble-modal__actions { margin: 10px 0 4px; }
        .gamble-option { position: relative; display: inline-block; width: 150px; margin: 8px 10px 4px 0; vertical-align: top; border: 1px solid #b99a7c; box-shadow: 0 1px 0 #fff inset, 0 1px 3px rgba(67, 37, 17, .25); background: #ead8ba url({{ asset('img/bg/common-bg.png') }}) repeat; overflow: hidden; text-align: center; }
        .gamble-option.disabled { opacity: .5; }
        .gamble-option__head { position: relative; z-index: 2; display: table; width: fit-content; max-width: calc(100% - 52px); height: 22px; margin: 8px auto 0; padding: 0 24px; box-sizing: border-box; background: url({{ asset('img/bg/info/tbl-usi_label-center.gif') }}) repeat-x; color: #ffe9ba; font-weight: bold; font-size: 11px; line-height: 20px; text-align: center; text-shadow: 0 1px 1px #4b160c; }
        .gamble-option__head::before, .gamble-option__head::after { position: absolute; top: 0; width: 27px; height: 22px; content: ''; }
        .gamble-option__head::before { left: -23px; background: url({{ asset('img/bg/info/tbl-usi_label-left.gif') }}) no-repeat; }
        .gamble-option__head::after { right: -23px; background: url({{ asset('img/bg/info/tbl-usi_label-right.gif') }}) no-repeat; }
        .gamble-option__body { padding: 10px 10px 12px; }
        .gamble-option .chance { margin: 2px 0 6px; font-size: 22px; font-weight: 700; text-shadow: 0 1px 0 #fff4d6; }
        .gamble-option .chance.high { color: #2a7a2a; }
        .gamble-option .chance.mid { color: #a06a00; }
        .gamble-option .chance.low { color: #ba0000; }
        .gamble-option__divider { position: relative; width: 88%; height: 11px; margin: 4px auto 8px; }
        .gamble-option__divider::before { position: absolute; top: 5px; right: 0; left: 0; height: 1px; background: linear-gradient(90deg, transparent, #9a704f 18%, #9a704f 82%, transparent); content: ''; }
        .gamble-option__divider::after { position: absolute; top: 2px; left: 50%; width: 7px; height: 7px; border: 1px solid #895936; background: #d4aa70; content: ''; transform: translateX(-50%) rotate(45deg); }
        .gamble-option__row { padding: 1px 4px; color: #5c4433; }
        .gamble-option__footer { margin-top: 8px; }
        [v-cloak] { display: none; }
    </style>
    {!! $itemTooltipScript !!}
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script>window.gebi = window.gebi || function (id) { return document.getElementById(id); };</script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @vite('resources/js/reputation-exchange/app.js')
</head>
<body leftmargin="0" rightmargin="0">
<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0; top: 0"></div>
<style>
    .reputation-top-tabs > tbody { display: block; }
    .reputation-top-tabs > tbody > tr { display: flex; align-items: flex-start; }
    .reputation-top-tabs > tbody > tr > td { display: block; flex: 0 0 auto; width: auto; white-space: nowrap; }
    .reputation-top-tabs > tbody > tr > td.reputation-top-tabs__spacer { flex: 1 1 auto; }
    .reputation-top-tabs img { display: block; }
    .reputation-top-tabs > tbody > tr > td:has(> a) { box-sizing: border-box; height: 21px; padding: 3px 2px 4px !important; line-height: 14px; }
    .reputation-top-tabs > tbody > tr > td > a { display: block; line-height: 14px; text-decoration: none; }
    .reputation-top-tabs br { display: none; }
</style>
<table class="reputation-top-tabs" border="0" cellspacing="0" cellpadding="0" width="100%" style="position:relative;top:0">
    <tbody><tr height="21">
        <td width="19"><img src="{{ asset('img/bg/btn/btn-left2.gif') }}" width="19" height="21" alt=""></td>
        <td align="center" style="background:url({{ asset('img/bg/btn/btn-cent2.gif') }}) center top repeat-x;padding:0 2px 6px"><a href="{{ route('reputation_exchange', ['id' => $page->structureId]) }}" class="btn_2">{{ $mode === 'gamble' ? 'Обмен ресурсов' : 'Обмен реликтов' }}</a></td>
        <td width="19"><img src="{{ asset('img/bg/btn/btn-right2.gif') }}" width="19" height="21" alt=""></td>
        <td class="reputation-top-tabs__spacer"></td>
        <td width="19"><img src="{{ asset('img/bg/btn/btn-left1.gif') }}" width="19" height="21" alt=""></td>
        <td align="center" style="background:url({{ asset('img/bg/btn/btn-cent1.gif') }}) center top repeat-x;padding:0 2px 6px"><a href="{{ route('location') }}" class="btn_1">Выход</a></td>
        <td width="19"><img src="{{ asset('img/bg/btn/btn-right1.gif') }}" width="19" height="21" alt=""></td>
    </tr></tbody>
</table>
<div id="reputation-exchange-app" v-cloak></div>
<script id="reputation-exchange-data" type="application/json">{!! \Illuminate\Support\Js::encode([
    'mode' => $mode,
    'page' => $page,
    'actionUrl' => $actionUrl,
    'infoBaseUrl' => $infoBaseUrl,
    'initialMessage' => $initialMessage,
]) !!}</script>
@if($initialMessage)
    <script>window.parent.showErrorIframe?.(@js($initialMessage));</script>
@endif
</body>
</html>
