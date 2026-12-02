<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @if($itemTooltips ?? false)
        <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @endif
    @vite($entry)
</head>
<body>
    @isset($navigation)
        @if($navigation === 'player::partials.tabs')
            {{-- Вкладки персонажа рисует Vue (PlayerTabs) в верхней планке рамки; сервер отдаёт только данные. --}}
            <script id="game-page-navigation" type="application/json">{!! \Illuminate\Support\Js::encode(\App\Modules\Player\Presentation\ViewData\PlayerTabs::items((string) (($navigationData ?? [])['group'] ?? ''))) !!}</script>
        @else
            @include($navigation, $navigationData ?? [])
        @endif
    @endisset
    <div id="game-page-app"></div>
    @if($itemTooltips ?? false)
        <div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001"></div>
    @endif
    <noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ $title }}</a></noscript>
    <script id="game-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($payload) !!}</script>
</body>
</html>
