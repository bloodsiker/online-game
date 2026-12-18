<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Предметы на локации') }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('item::partials.socket-styles')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @vite('resources/js/location-loot/app.js')
    @include('components.game.loot-panel-styles')
    <style>
        html, body { min-height: 100%; }
        body { margin: 0; padding: 10px; background: transparent; color: #2d1600; font: 11px Tahoma, sans-serif; }
        .loot-state:not(:empty) { margin-bottom: 8px; }
        .loot-board input:disabled { cursor: wait; }
    </style>
</head>
<body>
    <div id="location-loot-app"></div>
    <script id="location-loot-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
    @if(session('message'))
        <script>window.top.showErrorIframe?.(@js(session('message')));</script>
    @endif
</body>
</html>
