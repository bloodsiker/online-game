<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.favicons')
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" id="game-viewport" content="width=device-width, initial-scale=1.0">
    <script>
        // Телефон/планшет: показываем игру как на десктопе (ширина 1280px): страница сама вписывается в экран,
        // дальше игрок увеличивает нужное место пальцами. Элементы под узкий экран не перестраиваются.
        (function () {
            var shortSide = Math.min(screen.width, screen.height);
            if (shortSide < 900) {
                document.getElementById('game-viewport').setAttribute('content', 'width=1280, user-scalable=yes, maximum-scale=5');
            }
        })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('ui.game') }}</title>
    <script>window.gameSettings = @js($gameSettings ?? \App\Modules\User\Domain\Settings\GameSettingsDefinition::defaults());</script>
    <script src="{{ asset('js/notification-sounds.js') }}?v={{ filemtime(public_path('js/notification-sounds.js')) }}" data-sound-base="{{ asset('audio/notifications') }}/" defer></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}" defer></script>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    @vite('resources/js/app.js')
    @if ($gameSettings['character_tutorial_pending'] ?? false)
        @vite('resources/js/character-tutorial/app.js')
    @endif
    <style>
        html {
            height: 100%;
        }
        body {
            height: 100vh;
            margin: 0;
            background-color: #ffe4aa;
            overflow-y: hidden;
            font-family: Tahoma;
            font-size: 14px;
        }

        .game-layout {
            display: grid;
            grid-template-rows: 90px minmax(0, 1fr) 12px minmax(105px, 30%);
            height: 100%;
        }
        .game-layout > .tbl-main_top-bg {
            display: grid;
            align-items: center;
            height: auto;
        }
        .game-panels {
            display: flex;
            min-height: 0;
        }
        .game-panel {
            flex: 0 0 auto;
        }
        #game-panel {
            flex: 1 1 0;
            min-width: 0;
        }
        .game-panel-frame {
            position: relative;
        }
        .game-panel-frame > iframe {
            position: absolute;
            inset: 0;
        }
        .game-layout iframe {
            display: block;
        }

        .pts-form__free { text-align: center; margin-bottom: 8px; font-size: 11px; color: #2a1a0e; }
        .pts-form__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 6px 2px; border-bottom: 1px solid #e8d4c0; }
        .pts-form__row label { width: 82px; flex-shrink: 0; font-weight: bold; color: #2a1a0e; }
        .pts-form__base { width: 56px; flex-shrink: 0; font-size: 12px; }
        .pts-form__base b, .pts-form__free b { color: #8b2000; }
        .pts-form__bonus { color: #2a7a2a; font-size: 11px; }
        .pts-form__bonus.is-negative { color: #8b2020; }
        .pts-form__field { display: flex; align-items: center; gap: 5px; }
        .pts-form__field button {
            width: 24px; height: 24px; border: 1px solid #a07040; border-radius: 3px;
            background: url(/img/bg/table-header.jpg) repeat-x top left #c8924a; color: #461c0b;
            font-weight: bold; font-size: 15px; cursor: pointer; padding: 0; line-height: 1;
            text-shadow: 0 1px 0 rgba(255, 255, 255, .4); box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25);
        }
        .pts-form__field button:disabled { opacity: .55; cursor: default; }
        .pts-form__field input {
            width: 34px; text-align: center; border: 1px solid #cebbaa; border-radius: 3px; padding: 3px 0;
            font: bold 12px Tahoma, sans-serif; color: #461c0b; background: #fffaf3;
        }
        .pts-form__total { margin-left: 4px; font-size: 12px; color: #555; }
        .pts-form__total b { color: #2a1a0e; }
        .pts-form__error { margin-top: 8px; padding: 5px 8px; background: #feefb6; border: 1px solid #e0d080; border-radius: 4px; font-size: 11px; color: #5a4a00; }
        .pts-form__actions { display: flex; gap: 8px; margin: 12px 0 6px; justify-content: center; }

        #pts-modal > .popup_global_container {
            width: 400px;
        }

        #pts-modal[data-mode="points"] > .popup_global_container {
            width: min(440px, calc(100dvw - 24px));
        }

        .tbl-main_top-bg {
            background-image: url({{ asset('img/bg/tbl-main_top-bg.gif') }});
            background-repeat: repeat-x;
            height: 73px;
        }
        .bg {
            background-color: #000;
            background-image: url({{ asset('img/bg/bg.gif') }});
            background-attachment: fixed;
            background-position: 0 5px;
        }
        .tbl-sts_top {
            background-image: url({{ asset('img/bg/tbl-sts_top.gif') }});
            background-repeat: repeat-x;
            background-position: bottom;
            height: 19px;
        }
        .tbl-sts-bb {
            background: url({{ asset('img/bg/tbl-sts.png') }}) left top repeat-x;
        }
        .tbl-sts b {
            background: url({{ asset('img/bg/tbl-sts.png') }}) no-repeat;
            display: block;
            height: 19px;
            overflow: hidden;
            width: 19px;
        }
        .tbl-sts-lt b {
            background-position: 0 -50px;
        }
        .tbl-sts-rt b {
            background-position: 0 -100px;
        }
        .tbl-sts-lb b {
            background-position: 0 -170px;
        }
        .tbl-sts-rb b {
            background-position: 0 -219px;
        }
        .tbl-sts-ltb b {
            background-position: 0 -69px;
            height: 20px;
        }
        .tbl-sts-lbt b {
            background-position: 0 -150px;
            height: 20px;
        }
        .tbl-sts-rtb b {
            background-position: 0 -119px;
            height: 20px;
        }
        .tbl-sts-rbt b {
            background-position: 0 -200px;
            height: 20px;
        }
        .tbl-sts_left {
            background-image: url({{ asset('img/bg/tbl-sts_left.gif') }});
            background-repeat: repeat-y;
            width: 19px;
            background-position: right;
        }
        .tbl-sts_right {
            background-image: url({{ asset('img/bg/tbl-sts_right.gif') }});
            background-repeat: repeat-y;
            width: 19px;
        }
        .bgg {
            background-image: url({{ asset('img/bg/bgg.gif') }});
        }


        /** red line **/
        .tbl-main_left-bottom-bg {
            background: url({{ asset('img/bg/tbl-main_left-bottom-bg.gif') }}) no-repeat bottom;
            height: 9px;
        }
        .tbl-main_center-bottom {
            background: url({{ asset('img/bg/tbl-main_center-bottom.gif') }}) repeat-x bottom;
            height: 9px;
        }
        .tbl-main_right-bottom-bg {
            background: url({{ asset('img/bg/tbl-main_right-bottom-bg.gif') }}) no-repeat bottom;
            height: 9px;
        }

        .td-map {
            padding: 0 !important;
            overflow: hidden;
        }

        .map-wrapper {
            width: 340px;
            overflow: hidden;
            transition: width 0.3s ease, opacity 0.3s ease;
            opacity: 1;
            height: 100%;
        }

        .map-wrapper.hidden {
            width: 0;
            opacity: 0;
        }
        @if(!($gameSettings['show_item_tooltips'] ?? true))
        #hotbar .slot[data-entity-type="item"] .tooltip { display: none; }
        @endif
        .hotbar-picker-dialog { padding: 0; border: 0; background: transparent; overflow: visible; max-width: 96vw; }
        .hotbar-picker-dialog::backdrop { background: rgba(0, 0, 0, .45); overflow: hidden; overscroll-behavior: contain; }
        .hotbar-picker-dialog iframe { display: block; width: min(880px, 96vw); height: min(600px, 90vh); border: 0; background: transparent; }

        .map-toggle-btn {
            position: absolute;
            top: 50%;
            left: -3px;
            transform: translateY(-50%);
            width: 14px;
            height: 70px;
            background: linear-gradient(to bottom, #e0b870, #b07030, #e0b870);
            border: 1px solid #7a4010;
            border-right: none;
            border-radius: 8px 0 0 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            box-shadow: -2px 0 6px rgba(0,0,0,0.35);
            transition: background 0.15s, left 0.3s ease;
            z-index: 10;
        }
        .map-toggle-btn:hover {
            background: linear-gradient(to bottom, #f0cc88, #c88040, #f0cc88);
        }
        .map-toggle-btn:active {
            background: linear-gradient(to bottom, #a06020, #d4a060, #a06020);
        }
        .map-toggle-arrow {
            display: inline-block;
            width: 0;
            height: 0;
            border-top: 5px solid transparent;
            border-bottom: 5px solid transparent;
            border-right: 6px solid #4a1a00;
            transition: transform 0.3s ease;
        }
        .map-toggle-arrow.open {
            transform: rotate(180deg);
        }
        .td-map--left .map-toggle-btn {
            left: auto;
            right: -3px;
            border-right: 1px solid #7a4010;
            border-left: none;
            border-radius: 0 8px 8px 0;
            box-shadow: 2px 0 6px rgba(0,0,0,0.35);
            transition: background 0.15s, right 0.3s ease;
        }
        .td-map--left .map-toggle-arrow {
            border-right: none;
            border-left: 6px solid #4a1a00;
        }
    </style>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body class="bg">

<div class="tbl-main_top-right-bg" style="position: absolute;width: 60px;height: 90px;top: 0;left: 0;">
    <img src="{{ asset('img/bg/main_corner_left.png') }}" width="65" height="66" border="0">
</div>
<div class="tbl-main_top-right-bg" style="position: absolute;width: 60px;height: 90px;top: 0;right: 5px;">
    <img src="{{ asset('img/bg/main_corner_right.png') }}" width="65" height="66" border="0">
</div>

<div class="game-layout">
    <div class="tbl-main_top-bg">
        <iframe id="menu-frame" width="100%" height="78" frameborder="0" src="{{ route('menu') }}"></iframe>
    </div>
    <div class="game-panels">
        <div class="game-panel">
            <table width="258" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                <tr height="33">
                    <td width="19" valign="bottom" align="right" class="tbl-sts tbl-sts-lt"><b></b></td>
                    <td class="tbl-sts_top" align="left" valign="top"></td>
                    <td width="19" valign="bottom" class="tbl-sts tbl-sts-rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-sts_left" valign="top">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" align="right" class="tbl-sts tbl-sts-ltb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" align="right" class="tbl-sts tbl-sts-lbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                    <td id="hero_content" class="bgg game-panel-frame" align="left" valign="top" width="100%">

                        <iframe width="100%" name="hero" height="100%" frameborder="0" id="character-frame" src="{{ route('hero') }}"></iframe>

                    </td>
                    <td valign="top" class="tbl-sts_right">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" class="tbl-sts tbl-sts-rtb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" class="tbl-sts tbl-sts-rbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr height="19">
                    <td align="right" class="tbl-sts tbl-sts-lb"><b></b></td>
                    <td class="tbl-sts tbl-sts-bb">&nbsp;</td>
                    <td class="tbl-sts tbl-sts-rb"><b></b></td>
                </tr>
                </tbody>
            </table>
        </div>
        @if(($gameSettings['show_map'] ?? true) && ($gameSettings['map_side'] ?? 'right') === 'left')
            @include('interface::partials.sidebar-map')
        @endif
        <div class="game-panel" id="game-panel">
            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                <tr height="33">
                    <td width="19" valign="bottom" align="right" class="tbl-sts tbl-sts-lt"><b></b></td>
                    <td class="tbl-sts_top" align="left" valign="top"></td>
                    <td width="19" valign="bottom" class="tbl-sts tbl-sts-rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-sts_left" valign="top">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" align="right" class="tbl-sts tbl-sts-ltb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" align="right" class="tbl-sts tbl-sts-lbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>

                    <td id="body_content" class="bgg game-panel-frame" align="left" valign="top" width="100%">

                        <iframe width="100%" name="game" height="100%" frameborder="0" id="game-frame" src="{{ route('location') }}"></iframe>

                        <div class="drag-overlay" id="drag-overlay"></div>
                        @include('interface::partials.hotbar')
                        <script>
                            let mapVisible = @json($gameSettings['show_map'] ?? true);
                            let mapHiddenForGathering = false;

                            function applyMapState() {
                                const mapWrapper = document.getElementById('map-wrapper');
                                const mapArrow   = document.getElementById('map-toggle-arrow');
                                const mapBtn     = document.querySelector('.map-toggle-btn');
                                if (!mapWrapper || !mapArrow || !mapBtn) return;
                                const mapOnLeft = mapBtn.closest?.('.td-map--left');
                                if (mapVisible && !mapHiddenForGathering) {
                                    mapWrapper.classList.remove('hidden');
                                    mapArrow.classList.add('open');
                                    mapBtn.style[mapOnLeft ? 'right' : 'left'] = '-3px';
                                } else {
                                    mapWrapper.classList.add('hidden');
                                    mapArrow.classList.remove('open');
                                    mapBtn.style[mapOnLeft ? 'right' : 'left'] = mapOnLeft ? '-8px' : '-16px';
                                }
                            }

                            function toggleMap(show) {
                                if (show === undefined) {
                                    mapVisible = !mapVisible;
                                } else {
                                    mapVisible = !!show;
                                }
                                applyMapState();
                            }

                            function setMapHiddenForGathering(hidden) {
                                mapHiddenForGathering = !!hidden;
                                applyMapState();
                            }

                            document.addEventListener('DOMContentLoaded', applyMapState);
                        </script>

                    </td>
                    <td valign="top" class="tbl-sts_right">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" class="tbl-sts tbl-sts-rtb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" class="tbl-sts tbl-sts-rbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr height="19">
                    <td align="right" class="tbl-sts tbl-sts-lb"><b></b></td>
                    <td class="tbl-sts tbl-sts-bb">&nbsp;</td>
                    <td class="tbl-sts tbl-sts-rb"><b></b></td>
                </tr>
                </tbody>
            </table>
        </div>
        @if(($gameSettings['show_map'] ?? true) && ($gameSettings['map_side'] ?? 'right') !== 'left')
            @include('interface::partials.sidebar-map')
        @endif
    </div>
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
        <tr>
            <td width="66" class="tbl-main_left-bottom-bg"></td>
            <td class="tbl-main_center-bottom"></td>
            <td width="64" class="tbl-main_right-bottom-bg"></td>
        </tr>
        <tr>
            <td colspan="3" height="3"></td>
        </tr>
        </tbody>
    </table>
    <iframe id="chat-frame" height="100%" width="100%" frameborder="0" scrolling="no" src="{{ route('chat') }}"></iframe>
</div>

<style>
    #artifact_alt .aa-table {
        border-radius: 30px 30px 0 0;
        box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, 0.2);
        font-size: 11px;
    }
    .aa-tl {
        background: url(/img/bg/item_info/tbl-pop_corner-top-left.gif) no-repeat;
        width: 14px;
        height: 24px;
    }
    .aa-t {
        background: url(/img/bg/item_info/tbl-pop_top.gif);
        height: 24px;
    }
    .aa-tr {
        background: url(/img/bg/item_info/tbl-pop_corner-top-right.gif) no-repeat;
        width: 14px;
        height: 24px;
    }
    .aa-l {
        background: url(/img/bg/item_info/tbl-pop_left.gif) repeat-y;
        width: 14px;
    }
    .aa-r {
        background: url(/img/bg/item_info/tbl-pop_right.gif) repeat-y;
        width: 14px;
    }
    .aa-bl {
        background: url(/img/bg/item_info/tbl-pop_corner-bottom-left.gif) no-repeat;
        width: 14px;
        height: 5px;
    }
    .aa-b {
        background: url(/img/bg/item_info/tbl-pop_bottom.gif) repeat-x;
        height: 5px;
    }
    .aa-br {
        background: url(/img/bg/item_info/tbl-pop_corner-bottom-right.gif) no-repeat;
        width: 14px;
        height: 5px;
    }
    .list_dark {
        background-color: #F4BB8A;
    }
    .skill_list td {
        padding: 0 7px;
    }
    .redd, .redd * {
        color: #BA0000 !important;
    }
    .red, .red * {
        color: #d00000;
    }
    img {
        vertical-align: middle;
    }
    .b {
        font-weight: bold;
    }
</style>

<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0;top: 0"></div>





<div id="systemConfirm_close_div" class="error_div btn_sys_confirm_close" style="display:none; z-index: 1000;"></div>
<div class="popup_global_container" id="systemConfirm_div" style="z-index: 10010; position: absolute; display: none; width: 435px; top:0px; left: 0px;">
    <div class="popup-top-left">
        <div class="popup-top-right">
            <div class="popup-top-center">
                <div class="popup_global_title" id="systemConfirm_title"></div>
            </div>
        </div>
        <div class="popup_global_close_btn btn_sys_confirm_close"></div>
    </div>

    <div class="popup-left-center">
        <div class="popup-right-center">
            <div class="popup_global_content" style="padding: 20px;">
                <div id="confirm_ms" style="text-align: center;">

                </div>
                <div style="text-align: center;">
                    <b class="butt1 pointer " ><b><input value="OK" type="submit" onClick="if(document._submit)return false;document._submit=true;" style="width:50px" ID="btnOk"></b></b> <b class="butt1 btn_sys_confirm_close pointer " ><b><input value="{{ __('ОТМЕНА') }}" type="button" style="width:60px"></b></b>
                </div>
            </div>
        </div>
    </div>

    <div class="popup-left-bottom">
        <div class="popup-right-bottom">
            <div class="popup-bottom-center"></div>
        </div>
    </div>
</div>


<div id="error_div" class="error_div" style="display: none; z-index: 1000; width: 100%; height: 100vh;"></div>
<img src="{{ asset('data/img/close.png') }}" width="27" height="27" alt="{{ __('Выход') }}" title="{{ __('Выход из игры') }}"
     style="position: absolute; top: 0; right: 8px; z-index: 1005; cursor: pointer;" onclick="showLogoutConfirm()">

<div id="fullscreen_button" title="{{ __('Полноэкранный режим') }}"
     style="position: absolute; top: 50px; right: 3px; z-index: 1005; cursor: pointer;" onclick="toggleFullscreen()">
    <img id="fsc_img" src="{{ asset('data/img/fscreen.png') }}" width="20" height="20" alt="">
</div>

{{-- Панель смайлов (как smiles.php на проде): живёт в главном окне, чтобы ложиться поверх фреймов --}}
@php
    $chatSmiles = \App\Modules\Chat\Application\Services\MessageRenderer::SMILES;
    $smilePages = array_chunk($chatSmiles, 40, true);
@endphp
<style>
    #smiles_panel {
        display: none;
        position: fixed;
        right: 8px;
        bottom: 50px;
        width: 356px;
        z-index: 1000;
        padding: 4px;
        border: 1px solid #6f4a24;
        background: url({{ asset('img/bg/bgg.gif') }});
        box-shadow: 2px 2px 8px rgba(0, 0, 0, .45);
    }
    .smiles-page { display: none; height: 220px; overflow: hidden; }
    .smiles-page.active { display: block; }
    .smiles-grid { width: 100%; border-collapse: collapse; border-spacing: 0; }
    .smiles-grid td {
        width: 40px;
        height: 40px;
        padding: 1px;
        border: 1px solid #C49485;
        text-align: center;
        vertical-align: middle;
        cursor: pointer;
    }
    .smiles-grid td:hover { background-color: #fff; }
    .smiles-grid td img { max-height: 40px; max-width: 40px; vertical-align: middle; border: 0; }
    .smiles-pager { margin-top: 4px; }
    .smiles-pager table { width: 100%; border-collapse: collapse; }
    .smiles-pager td { color: #8D2616; height: 17px; text-align: center; vertical-align: middle; padding: 0 1px; font-size: 11px; }
    .smiles-pager .lbl { font-weight: bold; white-space: nowrap; text-align: left; width: 10px; }
    .pg-num {
        width: 17px;
        height: 17px;
        cursor: pointer;
        background: url({{ asset('data/img/pg-inact.gif') }}) no-repeat center center;
    }
    .pg-num a { color: #8D2616; font-size: 9px; font-weight: bold; text-decoration: none; }
    .pg-num.active { background-image: url({{ asset('data/img/pg-act.gif') }}); }
    .pg-num.active a { color: #FFF3D2; }
    .pg-arrow { cursor: pointer; vertical-align: middle; }
</style>
<div id="smiles_panel">
    @foreach($smilePages as $p => $pageSmiles)
        <div class="smiles-page{{ $p === 0 ? ' active' : '' }}" data-page="{{ $p }}">
            <table class="smiles-grid">
                @foreach(array_chunk($pageSmiles, 8, true) as $row)
                    <tr>
                        @foreach($row as $code => $img)
                            <td onclick="pickSmile('{{ $code }}')" title="{{ $code }}"><img src="{{ asset('data/smiles/' . $img) }}" alt="{{ $code }}"></td>
                        @endforeach
                        @for($i = count($row); $i < 8; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    <div class="smiles-pager">
        <table>
            <tbody>
            <tr>
                <td class="lbl"><nobr>{{ __('Страницы:') }}&nbsp;</nobr></td>
                @foreach($smilePages as $p => $pageSmiles)
                    <td class="pg-num{{ $p === 0 ? ' active' : '' }}" data-page="{{ $p }}" onclick="smilesPage({{ $p }})"><a href="#" onclick="return false;">{{ $p + 1 }}</a></td>
                @endforeach
                <td style="text-align: left;"></td>
                <td width="1%" nowrap style="text-align: right;">
                    <img id="smiles-prev" class="pg-arrow" src="{{ asset('data/img/p-left-gray.gif') }}" width="29" height="17" title="{{ __('Предыдущая') }}" onclick="smilesPageShift(-1)">
                    <img src="{{ asset('data/img/pg-act.gif') }}" width="17" height="17" style="vertical-align: middle;">
                    <img id="smiles-next" class="pg-arrow" src="{{ asset('data/img/p-right-red.gif') }}" width="29" height="17" title="{{ __('Следующая') }}" onclick="smilesPageShift(1)">
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<script>
    var smilesCurrentPage = 0;
    var smilesPagesTotal = {{ count($smilePages) }};

    function toggleSmiles() {
        var panel = document.getElementById('smiles_panel');
        panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
    }

    function hideSmiles() {
        document.getElementById('smiles_panel').style.display = 'none';
        // отжать кнопку смайлов в нижней панели чата
        try {
            var chatFrame = document.getElementById('chat-frame');
            var bottomFrame = chatFrame.contentDocument.getElementById('bottom-frame');
            bottomFrame.contentWindow.chatResetSmileBtn();
        } catch (e) {}
    }

    function pickSmile(code) {
        try {
            var chatFrame = document.getElementById('chat-frame');
            var bottomFrame = chatFrame.contentDocument.getElementById('bottom-frame');
            bottomFrame.contentWindow.postMessage({ type: 'insertItem', code: code + ' ' }, '*');
        } catch (e) {}
    }

    function smilesPage(n) {
        if (n < 0 || n >= smilesPagesTotal) return;
        smilesCurrentPage = n;
        document.querySelectorAll('.smiles-page').forEach(function (p) {
            p.classList.toggle('active', parseInt(p.dataset.page) === n);
        });
        document.querySelectorAll('.pg-num').forEach(function (p) {
            p.classList.toggle('active', parseInt(p.dataset.page) === n);
        });
        document.getElementById('smiles-prev').src = n > 0
            ? '{{ asset('data/img/p-left-red.gif') }}'
            : '{{ asset('data/img/p-left-gray.gif') }}';
        document.getElementById('smiles-next').src = n < smilesPagesTotal - 1
            ? '{{ asset('data/img/p-right-red.gif') }}'
            : '{{ asset('data/img/p-right-gray.gif') }}';
    }

    function smilesPageShift(d) {
        smilesPage(smilesCurrentPage + d);
    }

    document.addEventListener('click', function (e) {
        var panel = document.getElementById('smiles_panel');
        if (panel.style.display === 'block' && !panel.contains(e.target)) {
            hideSmiles();
        }
    });
</script>

@include('interface::partials.map-settings-modal')
@include('interface::partials.chat-time-settings-modal')
@include('interface::partials.chat-afk-modal')
@include('interface::partials.chat-help-modal')

<div id="logout_confirm_overlay" style="display: none; position: fixed; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.45); z-index: 1100;" onclick="hideLogoutConfirm()"></div>
<div id="logout_confirm" class="popup_global_container" style="display: none; position: fixed; left: 50%; top: 30%; width: 380px; margin-left: -190px; z-index: 1101;">
    <div class="popup-top-left">
        <div class="popup-top-right">
            <div class="popup-top-center">
                <div class="popup_global_title">{{ __('Выход из игры') }}</div>
            </div>
        </div>
        <div class="popup_global_close_btn" onclick="hideLogoutConfirm();"></div>
    </div>
    <div class="popup-left-center">
        <div class="popup-right-center">
            <div class="popup_global_content" style="padding: 20px;">
                <div style="text-align: center;">
                    <b>{{ __('Вы уверены, что хотите выйти из игры?') }}</b>
                </div>
                <div style="margin-top: 25px; text-align: center;">
                    <b class="butt1 pointer"><b><input value="{{ __('ui.exit') }}" type="button" onclick="confirmLogout();" style="width: 100px;"></b></b>
                    <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="hideLogoutConfirm();" style="width: 100px;"></b></b>
                </div>
            </div>
        </div>
    </div>
    <div class="popup-left-bottom">
        <div class="popup-right-bottom">
            <div class="popup-bottom-center"></div>
        </div>
    </div>
</div>

<style>
    #game-message-items { margin: 8px 0 0; padding: 2px; list-style: none; overflow-x: auto; }
    #game-message-items:not([hidden]) { display: flex; justify-content: safe center; gap: 5px; }
    #game-message-items li {
        position: relative;
        flex: 0 0 72px;
        height: 71px;
        background: url('/main/images/user-reward-frame.png') no-repeat;
    }
    #game-message-items li:focus-visible { outline: 2px solid #7d390e; }
    #game-message-items img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; object-fit: contain; }
    #game-message-items .bpdig {
        position: absolute;
        left: 7px;
        bottom: 6px;
        padding: 0 3px;
        color: #fff;
        background: rgba(55, 25, 8, .82);
        font-weight: bold;
        line-height: 14px;
    }
</style>
<div id="game-message-overlay" class="error_div" style="display:none;z-index:1002;"></div>
<div id="game-message-modal" role="dialog" aria-modal="true" aria-labelledby="game-message-title" aria-describedby="game-message-content" style="display:none;position:fixed;z-index:1003;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:400px;">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="game-message-title"></div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeGameMessageModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:14px 18px 10px;">
                    <div id="game-message-item" hidden style="width:60px;height:60px;padding:5px 6px 6px;margin:0 auto 4px;background:url('{{ asset('main/images/user-reward-frame.png') }}') no-repeat;">
                        <img width="60" height="60" style="display:block;object-fit:contain;" alt="">
                    </div>
                    <div id="game-message-content" style="text-align:center;font-size:12px;line-height:1.45;color:#2a1a0e;white-space:pre-wrap;overflow-wrap:anywhere;"></div>
                    <ul id="game-message-items" aria-labelledby="game-message-content" hidden></ul>
                    <div id="game-message-actions" style="margin:14px 0 4px;text-align:center;"></div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
    </div>
</div>

<script>
    function showLogoutConfirm() {
        document.getElementById('logout_confirm_overlay').style.display = 'block';
        document.getElementById('logout_confirm').style.display = 'block';
    }

    function hideLogoutConfirm() {
        document.getElementById('logout_confirm_overlay').style.display = 'none';
        document.getElementById('logout_confirm').style.display = 'none';
    }

    function confirmLogout() {
        GameActionRequest.submit(@js(route('logout')));
    }

    function confirmDungeonExit(form, message, title) {
        openGameMessageModal({
            title: title || @js(__('Выход из данжа')),
            message: message,
            actions: [
                { label: @js(__('ui.exit')), onClick: function () {
                    closeGameMessageModal();
                    if (form.isConnected) HTMLFormElement.prototype.submit.call(form);
                } },
                { label: @js(__('ui.cancel')), onClick: closeGameMessageModal },
            ],
        });
        return false;
    }

    function toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            document.documentElement.requestFullscreen();
        }
    }

    // Иконка меняется и при выходе по Esc
    document.addEventListener('fullscreenchange', function () {
        document.getElementById('fsc_img').src = document.fullscreenElement
            ? '{{ asset('data/img/fscreen2.png') }}'
            : '{{ asset('data/img/fscreen.png') }}';
    });
</script>

@include('interface::partials.error-modal')

<script language="javaScript" src="{{ asset('js/common.js') }}"></script>
<script src="{{ asset('js/game-shortcuts.js') }}?v={{ filemtime(public_path('js/game-shortcuts.js')) }}"></script>

<script>
    function gebi(id){
        return document.getElementById(id)
    }
</script>
<script>
    GameShortcuts.init({
        frameId: 'game-frame',
        hotkeys: (window.gameSettings || {}).hotkeys,
        magicHotkeys: (window.gameSettings || {}).magic_hotkeys,
        handleModalKey: function (event) { return handleGameModalKey(event); },
        routes: {
            backpack: '{{ route('backpack') }}',
            magicSkill: '{{ url('/magic-skill?group=magic_skill') }}',
            character: '{{ route('character') }}',
            location: '{{ route('location') }}',
        },
        navigate: toLocation,
        useHotbarSlot: function (slotNumber) {
            if (typeof useAbility !== 'function') return false;
            const slot = document.querySelector('#hotbar-slots [data-slot="' + slotNumber + '"]');
            if (!slot || slot.classList.contains('empty')) return false;
            useAbility(slotNumber);
            return true;
        },
        openMap: function () {
            toggleMap(false);
            toLocation('{{ route('maps') }}');
        },
    });

    // Обработка сообщений от игрового iframe
    window.addEventListener('message', function (event) {
        const gameWindow = document.getElementById('game-frame')?.contentWindow;
        if (event.origin !== window.location.origin || (event.source !== window && event.source !== gameWindow)) return;
        if (typeof event.data?.url === 'string') toLocation(event.data.url);
    });

    function sendDataToGame(url) {
        return toLocation(url);
    }

    function toLocation(url) {
        const destination = GameActionRequest.sameOriginUrl(url);
        if (!destination) return false;

        const isAction = GameActionRequest.isAction(destination);
        if (isAction) {
            const now = Date.now();
            if (parent.actionRequestLockedUntil > now) {
                return false;
            }

            // Серверный cooldown — 1 секунда. Запас учитывает доставку
            // запроса, поэтому повторный клик не превращается в HTTP 429.
            // Переход в погоду (метель/попутный ветер) блокируется на свою длительность.
            const isMove = destination.pathname.startsWith('/location/move/');
            parent.actionRequestLockedUntil = now + (isMove && parent.moveCooldownDuration > 0 ? parent.moveCooldownDuration : 1200);
        }

        const gameFrame = document.getElementById('game-frame');
        gameFrame.contentWindow.hideItemTooltip?.();
        const tooltip = document.getElementById('artifact_alt');
        if (tooltip) {
            tooltip.style.display = 'none';
            tooltip.removeAttribute('data-id');
        }
        if (isAction) {
            const travel = gameFrame.contentWindow.travelToLocation;
            if (destination.pathname.startsWith('/location/') && typeof travel === 'function') {
                return travel(destination.href);
            }
            return GameActionRequest.submit(destination, gameFrame.name);
        }

        gameFrame.contentWindow.location.href = destination.href;

        return true;
    }

    function updateIframeWho() {
        const iframeWho = document.getElementById('who-frame');
        iframeWho.src = iframeWho.src;
    }

    function refreshChatChannels() {
        const chatFrame = document.getElementById('chat-frame');
        if (chatFrame) chatFrame.src = chatFrame.src;
    }
</script>

@include('interface::partials.realtime-and-actions')

@if(auth()->user()->is_admin)
    @include('interface::partials.admin-tools')
@endif

@include('interface::partials.certificate-modals')

@include('interface::partials.stat-points-modal')

@if(session('message'))
    <script>
        document.addEventListener('DOMContentLoaded', () => showErrorIframe(@js(session('message'))));
    </script>
@endif
<script>
    // Данные браузера для истории входов: один раз за вкладку, после загрузки игры и в простое — игру не тормозит.
    (function () {
        const flag = 'login_client_info_sent';
        try { if (sessionStorage.getItem(flag)) return; } catch (e) {}

        function collect() {
            const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection || {};
            const mode = ['standalone', 'fullscreen', 'minimal-ui'].find(m => window.matchMedia('(display-mode: ' + m + ')').matches) || 'browser';
            const data = {
                timezone: (Intl.DateTimeFormat().resolvedOptions() || {}).timeZone || null,
                language: navigator.language || null,
                languages: (navigator.languages || []).slice(0, 5).join(',') || null,
                screen_width: window.screen && screen.width || null,
                screen_height: window.screen && screen.height || null,
                viewport_width: window.innerWidth || null,
                viewport_height: window.innerHeight || null,
                pixel_ratio: window.devicePixelRatio || null,
                touch_points: navigator.maxTouchPoints || 0,
                color_scheme: window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light',
                display_mode: mode,
                connection_type: connection.effectiveType || null,
                connection_kind: connection.type || null,
                downlink: typeof connection.downlink === 'number' ? connection.downlink : null,
                rtt: typeof connection.rtt === 'number' ? connection.rtt : null,
                save_data: typeof connection.saveData === 'boolean' ? connection.saveData : null,
                device_memory: navigator.deviceMemory || null,
                cpu_cores: navigator.hardwareConcurrency || null,
            };
            Object.keys(data).forEach(function (key) { if (data[key] === null) delete data[key]; });

            return data;
        }

        function send() {
            try { sessionStorage.setItem(flag, '1'); } catch (e) {}
            fetch(@json(route('auth.session.client-info', [], false)), {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify(collect()),
            }).catch(function () {});
        }

        window.addEventListener('load', function () {
            if ('requestIdleCallback' in window) {
                requestIdleCallback(send, { timeout: 5000 });
            } else {
                setTimeout(send, 3000);
            }
        });
    })();
</script>
@if ($gameSettings['character_tutorial_pending'] ?? false)
    @include('interface::partials.character-tutorial')
@endif
</body>
</html>
