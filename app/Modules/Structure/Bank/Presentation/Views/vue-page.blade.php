<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $payload['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('interface::partials.game-translations')
    <script>window.itemTooltip = {};</script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/bank/app.js')
</head>
<body>
    <main id="bank-app"></main>
    <div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001"></div>
    <noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ $payload['title'] }}</a></noscript>
    <script id="bank-data" type="application/json">{!! \Illuminate\Support\Js::encode(['initialPage' => $payload, 'initialMessage' => session('message')]) !!}</script>
</body>
</html>
