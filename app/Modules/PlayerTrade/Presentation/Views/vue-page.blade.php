<!doctype html>
<html lang="{{ app()->getLocale() }}"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Торговля между игроками') }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('item::partials.socket-styles')
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    {!! $playerStatsScript !!}
    <script>window.itemTooltip = {};</script>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/player-trade-realtime.js') }}?v={{ filemtime(public_path('js/player-trade-realtime.js')) }}"></script>
    @vite('resources/js/player-trade/app.js')
</head><body>
    <div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
    <main id="player-trade-app"></main>
    <noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ __('Торговля между игроками') }}</a></noscript>
    <script id="player-trade-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body></html>
