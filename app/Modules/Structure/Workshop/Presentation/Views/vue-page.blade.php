<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $initialPage['structureName'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script>window.itemTooltip = @js($initialPage['tooltips']);</script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @vite('resources/js/tool-workshop/app.js')
</head>
<body class="ws-tool">
    <div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
    <main id="tool-workshop-app"></main>
    <script id="tool-workshop-data" type="application/json">{!! \Illuminate\Support\Js::encode([
        'page' => $initialPage,
        'message' => $initialMessage,
        'error' => $initialError,
        'success' => $initialSuccess,
    ]) !!}</script>
</body>
</html>
