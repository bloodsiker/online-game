<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __("Игра") }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/weather-fx.js') }}?v={{ filemtime(public_path('js/weather-fx.js')) }}" defer></script>
    <script src="{{ asset('js/treasure-hunt.js') }}?v={{ filemtime(public_path('js/treasure-hunt.js')) }}" defer></script>
    @vite(['resources/js/app.js', 'resources/js/location/app.js'])
    <style>
        #boss-notice { display: none; margin: 8px auto; padding: 6px 10px; max-width: 420px; text-align: center; font-weight: bold; color: #8B0000; background: rgba(139,0,0,.08); border: 1px solid rgba(139,0,0,.35); border-radius: 4px; }
        #boss-notice.boss-notice-visible { display: block; }
        body { height: 100%; margin: 0; color: #000; font-family: Tahoma; font-size: 14px; }
        a { color: #000000; }
        a:hover { color: #353434 }
        ul { padding-left: 0; }
        ul li { list-style-type: none; margin-bottom: 3px; }
        ul li a img { margin-right: 6px; border: 0; }
        .main-table { width: 100%; height: 100%; }
        .center { text-align: center; }
        .location-description { margin-top: 15px; margin-bottom: 10px; }
        .location-warning { margin-bottom: 10px; }
        .battle-description { margin-top: 15px; }
        .side-move { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 8px 15px; margin-top: 30px; }
        .color-red { color: red; }
        .location-scene { display: flow-root; }
        .location-image { float: right; width: min(420px, 48%); table-layout: fixed; margin: 0 0 8px 10px; }
        .location-image .tbl-usi_bg { padding: 4px; }
        .location-image img { display: block; width: 100%; height: auto; }
        .location-structures .tbl-usi_bg { padding: 4px 0 14px; }
        .location-structures .structures { margin: 5px; }
        .location-structures .structures > .butt1, .location-structures .structures > .butt1 > span { display: block; }
        .location-structures .structures :is(button.shop, a.button) { box-sizing: border-box; width: calc(100% - 66px); text-align: center; white-space: nowrap; }
        .location-heal-action { padding: 0; border: 0; background: transparent; color: inherit; font: inherit; cursor: pointer; }
        @media (max-width: 600px) {
            .location-image { float: none; width: min(100%, 420px); margin-inline: auto; }
        }
        span.butt1 a.button, span.butt1.disabled a.button {
            height: 38px;
            display: inline-block;
            line-height: 35px;
            border: 0;
            color: #f8dea4 !important;
            cursor: pointer;
            font-family: Tahoma;
            font-size: 11px !important;
            font-weight: 700;
            text-decoration: none;
            margin: 0 33px;
            background: transparent url({{ asset('img/bg/btn/tbl-btn2_center.png') }}) center top repeat-x;
            padding-bottom: 3px;
            outline: none;
        }
        .rep-divider {
            position: relative;
            width: 88%;
            height: 11px;
            margin: 7px auto 5px;
        }
        .rep-divider::before {
            position: absolute;
            top: 5px;
            right: 0;
            left: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #9a704f 18%, #9a704f 82%, transparent);
            content: '';
        }
        .rep-divider::after {
            position: absolute;
            top: 2px;
            left: 50%;
            width: 7px;
            height: 7px;
            border: 1px solid #895936;
            background: #d4aa70;
            content: '';
            transform: translateX(-50%) rotate(45deg);
        }

        /* --- Компас перемещения --- */
        .compass-wrap { width: 215px; display: flex; flex-direction: column; align-items: center; }
        .compass {
            position: relative;
            width: 120px;
            height: 120px;
            background-image: url({{ asset('img/compass-rose.png') }});
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
        }
        .compass-dir {
            position: absolute;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Tahoma;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            color: #4a2e12;
            text-shadow: 0 1px 0 rgba(255,235,190,.75), 0 -1px 1px rgba(0,0,0,.35);
            background: transparent;
            border: 1px solid transparent;
            transition: background .15s ease, box-shadow .15s ease, transform .15s ease, border-color .15s ease;
        }
        button.compass-dir { box-sizing: content-box; padding: 0; cursor: pointer; }
        .compass-dir.compass-disabled {
            color: #baae99;
            text-shadow: none;
            cursor: default;
            pointer-events: none;
        }
        .compass-dir-north { top: -32px; left: 50%; transform: translateX(-50%); }
        .compass-dir-south { bottom: -32px; left: 50%; transform: translateX(-50%); }
        .compass-dir-west { left: -46px; top: 49%; transform: translateY(-50%); }
        .compass-dir-east { top: 49%; transform: translateY(-50%); }
        html[lang="ru"] .compass-dir-east { right: -49px; }
        html[lang="uk"] .compass-dir-east { right: -43px; }
        /* Вверх/вниз — по диагонали справа: между севером и востоком, между востоком и югом. */
        .compass-dir-up, .compass-dir-down {
            width: 38px;
            height: 38px;
            font-size: 0;
            color: #caa15c;
            border: 1px solid rgba(173,122,42,.45);
            text-shadow: none;
            background-repeat: no-repeat, no-repeat;
            background-position: center, center;
            background-size: 22px 22px, 100% 100%;
        }
        .compass-dir-up.compass-disabled, .compass-dir-down.compass-disabled {
            color: #b5aa92;
            border-color: rgba(173,122,42,.2);
            opacity: .45;
        }
        .compass-dir-up {
            top: -6px;
            right: -30px;
            background-image: url({{ asset('img/up.png') }}), radial-gradient(circle, rgba(74,46,18,.25), rgba(74,46,18,.08) 70%);
        }
        .compass-dir-down {
            bottom: -6px;
            right: -30px;
            background-image: url({{ asset('img/down.png') }}), radial-gradient(circle, rgba(74,46,18,.25), rgba(74,46,18,.08) 70%);
        }
        .compass-search {
            display: inline-block;
            align-self: flex-start;
            margin-top: 34px;
            padding: 6px 16px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(255,223,150,.18), rgba(74,46,18,.1));
            border: 1px solid rgba(173,122,42,.5);
            color: #4a2e12 !important;
            text-decoration: none !important;
            font-size: 12px;
            font-weight: 700;
            transition: background .15s ease, box-shadow .15s ease;
        }
        .compass-search:hover {
            background: linear-gradient(180deg, rgba(255,223,150,.4), rgba(74,46,18,.15));
            box-shadow: 0 0 10px 2px rgba(255,214,130,.5);
            text-decoration: none !important;
        }
    </style>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body data-sound-context="location" data-sound-battle="{{ $page->hasBattle ? basename($page->battleUrl ?? '') : '' }}" data-sound-dungeon="{{ $page->dungeonSession?->sessionId ?? '' }}">
<table class="main-table" width="100%" height="100%" style="height: 100%" cellpadding="10" cellspacing="0" border="0">
    <tbody>
    <tr>
        <td style="vertical-align: top">
            <div id="location-context">@include('location::context')</div>
            @include('event::location-widget')

            <div id="location-scene" data-arrival-url="{{ route('location', ['arrival' => 1]) }}"></div>
            <script id="location-scene-data" type="application/json">{!! \Illuminate\Support\Js::encode(
                \App\Modules\Location\Presentation\ViewData\LocationScene::fromPage(page: $page),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ) !!}</script>
        </td>
    </tr>
    </tbody>
</table>

<script>
    @if(session('message'))
        try { window.parent.showErrorIframe(@js(session('message'))); } catch (e) {}
    @endif
    @if(session()->has('wallet_money') || session()->has('wallet_diamond'))
        parent.sendToFrame?.('character-frame', {
            @if(session()->has('wallet_money'))money: {{ (int) session('wallet_money') }},@endif
            @if(session()->has('wallet_diamond'))diamond: {{ (float) session('wallet_diamond') }},@endif
        });
    @endif
</script>
</body>
</html>
