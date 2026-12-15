<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('combo-cube.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/item_tooltip.css') }}">
    @vite('resources/js/combo-cube/app.js')
</head>
<body>
    @unless($page['modal'])
        <a href="{{ route('backpack.bag', ['group' => 'main']) }}">« {{ __('combo-cube.inventory') }}</a>
    @endunless
    <main id="combo-cube"></main>
    <script>
        window.comboCubePage = @js($page + ['labels' => __('combo-cube')]);
    </script>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body>
</html>
