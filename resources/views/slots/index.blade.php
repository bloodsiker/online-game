<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Персонаж') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    @vite('resources/js/hotbar-slots/app.js')
    <style>
        html {
            height: 100%;
        }
        body {
            height: 100%;
            margin: 0;
            color: #000;
            font-family: Tahoma;
            font-size: 12px;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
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

        .tbgr {
            background-color: #FADCC2;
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
        .slots-inset-frame {
            width: 100%;
            border-spacing: 0;
        }
        .common-inset-tl { background: url({{ asset('main/images/common-inset-tl.png') }}) no-repeat; }
        .common-inset-tr { background: url({{ asset('main/images/common-inset-tr.png') }}) no-repeat; }
        .common-inset-bl { background: url({{ asset('main/images/common-inset-bl.png') }}) no-repeat; }
        .common-inset-br { background: url({{ asset('main/images/common-inset-br.png') }}) no-repeat; }
        .common-inset-t { background: url({{ asset('main/images/common-inset-t.png') }}) repeat-x; }
        .common-inset-b { background: url({{ asset('main/images/common-inset-b.png') }}) repeat-x; }
        .common-inset-l { background: url({{ asset('main/images/common-inset-l.png') }}) repeat-y; }
        .common-inset-r { background: url({{ asset('main/images/common-inset-r.png') }}) repeat-y; }
        .common-inset-bg { background: #ffffd6; }
        .tbl-usi_bg {
            background-image: url({{ asset('img/bg/tbl-usi_bg.gif') }});
            background-repeat: repeat;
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
    </style>

    <style>
        .pctntr {
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }
        .user-effects-set {
            clear: both;
            margin-bottom: 5px;
            padding: 7px;
            border: 1px solid #e3b360;
            -moz-border-radius: 4px;
            -webkit-border-radius: 4px;
            border-radius: 4px;
        }
        .user-effects-set .backpack_list {
            overflow: hidden;
        }
        .backpack_list {
            margin: 0;
            padding: 0;
            min-height: 60px;
        }
        .user-effects-set__add {
            width: 58px !important;
            height: 58px !important;
            background: url(/img/icon/ico-plus.png) 50% 50% #edca9b no-repeat;
            border: 1px solid #db9f73;
            cursor: pointer;
            line-height: 58px;
            text-align: center;
        }
        .backpack_list li {
            list-style: none;
            height: 60px;
            width: 60px;
            margin: 1px;
            float: left;
            position: relative;
            zoom: 1;
        }
        .clearfix:after {
            content: ".";
            display: block;
            clear: both;
            visibility: hidden;
            line-height: 0;
            height: 0;
        }
        .user-effects-set__add.user-effects-set-active {
            border: 1px solid #ff0c0c;
            -moz-box-shadow: 0 0 10px rgba(255, 59, 59, .72);
            -webkit-box-shadow: 0 0 10px rgba(255, 59, 59, .72);
            box-shadow: 0 0 10px rgba(255, 59, 59, .72);
        }

        .popup_global_container {
            box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, 0.2);
        }
        .popup-top-left {
            position: relative;
            background: url(/img/bg/item_slot/popup-top-left.png) left top no-repeat;
        }
        .popup-top-right {
            background: url(/img/bg/item_slot/popup-top-right.png) right top no-repeat;
        }
        .popup_global_close_btn {
            position: absolute;
            right: -2px;
            top: -2px;
            width: 33px;
            height: 35px;
            background: url(/img/bg/item_slot/popup-close.png) right top no-repeat;
            cursor: pointer;
        }
        .popup-top-center {
            margin: 0 36px 0 17px;
            background: url(/img/bg/item_slot/popup-top-center.png) left top repeat-x;
        }
        .popup_global_title {
            height: 24px;
            padding-top: 10px;
            color: #f5f4bf;
            font-weight: bold;
            text-align: center;
        }
        .popup-left-center {
            position: relative;
            background: url(/img/bg/item_slot/popup-left-center.png) left top repeat-y;
        }
        .popup-right-center {
            background: url(/img/bg/item_slot/popup-right-center.png) right top repeat-y;
        }
        .popup_global_content {
            overflow: hidden;
            margin: 0 18px;
            background: url(/img/bg/item_slot/popup-main-bg.png) center center;
        }
        .popup-left-bottom {
            background: url(/img/bg/item_slot/popup-left-bottom.png) left bottom no-repeat;
        }
        .popup-right-bottom {
            background: url(/img/bg/item_slot/popup-right-bottom.png) right bottom no-repeat;
        }
        .popup-bottom-center {
            height: 17px;
            margin: 0 18px;
            background: url(/img/bg/item_slot/popup-bottom-center.png) center bottom repeat-x;
        }
        form {
            margin: 0px;
        }
        .b-filter {
            display: inline-block;
            position: relative;
            margin: 0 0 0 5px;
        }
        .b-filter__icon {
            position: absolute;
            z-index: 1;
            top: -1px;
            left: -5px;
            width: 23px;
            height: 23px;
            cursor: pointer;
            border: 0;
            background: url(/img/icon/btn-search.png) no-repeat;
        }
        .b-filter__reset {
            position: absolute;
            z-index: 1;
            top: 2px;
            right: 3px;
            width: 17px;
            height: 17px;
            cursor: pointer;
            border: 0;
            background: url(/img/icon/btn-clear.png) no-repeat;
        }
        .ff__input-wrap {
            display: inline-block;
            width: 150px;
            height: 23px;
            vertical-align: middle;
            background-position: 0 0;
        }
        .ff__input-wrap, .ff__input-wrap-inner {
            background: url(/img/bg/input/input.png) no-repeat;
        }
        .b-filter .ff__input-wrap {
            width: 210px;
        }
        .ff__input-wrap.it_focus {
            background-position: 0 -92px;
        }
        .ff__input-wrap.it_hover {
            background-position: 0 -46px;
        }
        .ff__input-wrap.it_focus .ff__input-wrap-inner {
            background-position: 100% -115px;
        }
        .ff__input-wrap-inner {
            position: relative;
            height: 100%;
            margin: 0 0 0 6px;
            padding: 0 6px 0 0;
            background-position: 100% -23px;
        }
        .ff__input-wrap-input {
            position: relative;
            height: 100%;
            margin: 0 4px;
        }
        .b-filter .ff__input-wrap-input {
            margin: 0 15px 0 21px;
        }
        .ff__input-wrap input {
            position: absolute;
            top: 4px;
            left: 0;
            width: 100% !important;
            margin: 0;
            padding: 0;
            font: 11px Tahoma, Arial, sans-serif;
            color: #6c382c;
            border: 0;
            background: none;
            outline: none;
        }
        .ff__input-wrap input::placeholder { color: #947453; }
        .ff__input-wrap:focus-within { background-position: 0 -92px; }
        .ff__input-wrap:focus-within .ff__input-wrap-inner { background-position: 100% -115px; }

        .backpack_list {
            margin: 0;
            padding: 0;
            min-height: 60px;
        }
        .backpack_list li {
            list-style: none;
            height: 60px;
            width: 60px;
            margin: 1px;
            float: left;
            position: relative;
            zoom: 1;
        }
        .backpack_list li.item {
            zoom: 1;
        }
        .bpdig {
            border: solid 1px #6f4a24 !important;
            background-color: #6e534c !important;
            width: 32px !important;
            height: 14px !important;
            color: #f6d9a6 !important;
            font-weight: bold !important;
            margin: 2px !important;
            text-align: center !important;
            position: absolute;
            bottom: 1px;
            left: 0px;
        }
        .hotbar-picker-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .hotbar-picker-panel {
            min-width: 0;
            padding: 6px;
            border: 1px solid #c69b65;
            background: rgba(255, 244, 217, .45);
        }
        .hotbar-picker-title {
            margin: 0 0 6px;
            color: #6c2818;
            font-size: inherit;
            font-weight: bold;
            text-align: center;
        }
        .hotbar-picker-panel .backpack_list {
            max-height: 190px;
            overflow-y: auto;
        }
        .hotbar-picker-panel .hotbar-pickable {
            width: 72px !important;
            height: 71px !important;
        }
        .hotbar-picker-panel .hotbar-pickable > button {
            position: absolute;
            top: 5px;
            left: 6px;
            z-index: 1;
            width: 60px;
            height: 60px;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: pointer;
        }
        .hotbar-slot-picture { display: block; width: 60px; height: 60px; }
        .hotbar-filled-slot { opacity: 1; }
        .hotbar-slot-remove {
            position: absolute; top: 0; right: 0; z-index: 10; padding: 1px 3px; border: 0;
            background: #8b0000; color: #fff; font-size: 10px; line-height: 1; cursor: pointer;
        }
        .hotbar-slot-number {
            position: absolute; bottom: 0; left: 0; right: 0; color: #fff; background: rgba(0, 0, 0, .5);
            font-size: 9px; text-align: center; pointer-events: none;
        }
        .hotbar-picker-search { padding: 0 0 10px; text-align: center; }
        .popup_global_close_btn { border: 0; }
        button.user-effects-set__add { box-sizing: content-box; padding: 0; }
        .hotbar-picker-panel .hotbar-picker-empty {
            float: none; width: auto; height: auto; padding: 10px; color: #666;
        }
        .hotbar-picker-error { margin-top: 8px; color: #8b0000; text-align: center; }
        .hotbar-picker-only { background: transparent; }
        .hotbar-picker-panel .hotbar-pickable::after {
            position: absolute;
            inset: 0;
            z-index: 2;
            width: 72px;
            height: 71px;
            background: url({{ asset('main/images/user-reward-frame.png') }}) 0 0 / 72px 71px no-repeat;
            content: '';
            pointer-events: none;
        }
        .hotbar-spell-mana {
            position: absolute;
            right: 2px;
            bottom: 2px;
            min-width: 16px;
            padding: 1px 3px;
            border: 1px solid #416c91;
            background: rgba(20, 55, 91, .85);
            color: #d9efff;
            font-size: 9px;
            font-weight: bold;
            line-height: 12px;
            text-align: center;
        }
        .hotbar-skill-tooltip {
            position: fixed;
            z-index: 10050;
            width: 260px;
            padding: 8px 10px;
            box-sizing: border-box;
            border: 1px solid #6f3b20;
            background: #f6e8c7 url({{ asset('img/bg/bgg.gif') }}) repeat;
            box-shadow: 2px 3px 7px rgba(38, 20, 9, .42), inset 0 0 0 2px rgba(255, 249, 219, .65);
            color: #4d3424;
            font: 11px/1.35 Tahoma, Arial, sans-serif;
            pointer-events: none;
        }
        .hotbar-skill-tooltip__name {
            margin: -3px -5px 6px;
            padding: 3px 6px 5px;
            color: #7e1e13;
            border-bottom: 1px solid #bd8b55;
            font-weight: bold;
            text-align: center;
        }
        .hotbar-skill-tooltip__kind {
            margin-bottom: 5px;
            color: #765033;
            font-style: italic;
            text-align: center;
        }
        .hotbar-skill-tooltip__stats {
            margin-top: 6px;
            padding-top: 5px;
            border-top: 1px dotted #a77b50;
        }
        .hotbar-skill-tooltip__stats b { color: #315e94; }
        @media (max-width: 620px) {
            .hotbar-picker-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>

    {!! $itemTooltipScript !!}
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body @if($pickSlot > 0) class="hotbar-picker-only" @endif>

@if($pickSlot > 0)
    @include('slots.partials.picker')
@else
<table class="regcolor" cellspacing="0" cellpadding="10" width="100%" height="100%">
    <tbody>
    <tr valign="top">
        <td>
            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                <tr height="22">
                    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                    <td class="tbl-shp-sml tt" valign="top" align="left">

                        @include('player::partials.tabs')

                    </td>
                    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-shp-sides ls">&nbsp;</td>
                    <td class="tbl-usi_bg" valign="top" style="padding: 4px 0 4px 0">

                        <table class="coll w100 h100">
                            <tbody>
                            <tr>
                                <td valign="top" id="user-effects-sets" class="instapockets-set">
                                    <div class="user-effects-set" data-id="hotbar">
                                        <x-game.inset-frame class="slots-inset-frame">
                                            <div id="hotbar-slot-list-host"></div>
                                            <div id="hotbar-slot-error"></div>
                                        </x-game.inset-frame>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td valign="top">
                                    @include('slots.partials.picker')
                                </td>
                            </tr>
                            </tbody>
                        </table>

                    </td>
                    <td class="tbl-shp-sides rs">&nbsp;</td>
                </tr>
                <tr height="18">
                    <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
                    <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
                    <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>
@endif

<div id="hotbar-slots-app"></div>
@include('slots.partials.vue-data')

@if(session()->has('message'))
    <script>window.parent?.showErrorIframe?.(@js(session('message')));</script>
@endif
</body>
</html>
