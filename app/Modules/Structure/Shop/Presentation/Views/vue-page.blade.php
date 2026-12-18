<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $shopPage['name'] ?? __('Магазин') }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    {!! $playerStatsScript !!}
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/shop-cart-quantity.js') }}?v={{ filemtime(public_path('js/shop-cart-quantity.js')) }}"></script>
    @vite('resources/js/shop/app.js')
    @include('item::partials.socket-styles')
</head>
<body>
    <main id="shop-app">{{ __('Загрузка…') }}</main>
    <script>
        window.shopPage = @js($shopPage);
        window.shopInitialError = @js(session('message'));
    </script>
</body>
</html>
