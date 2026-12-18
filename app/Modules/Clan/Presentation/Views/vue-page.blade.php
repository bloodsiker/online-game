<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Клан') }} — {{ $page['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script defer src="{{ asset('js/monster_ability_tooltip.js') }}?v={{ filemtime(public_path('js/monster_ability_tooltip.js')) }}"></script>
    <script defer src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @vite('resources/js/clan/app.js')
    @include('item::partials.socket-styles')
</head>
<body>
    <main id="clan-app">
        <nav>
            @foreach($tabs as $tab)
                <a href="{{ $tab['url'] }}" @if($tab['key'] === $page['tab']) aria-current="page" @endif>{{ $tab['label'] }}</a>
            @endforeach
        </nav>
    </main>
    <div id="skill_effect_alt" style="display:none;position:fixed;z-index:100000;"></div>
    <div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
    <script id="clan-data" type="application/json">{!! \Illuminate\Support\Js::encode(['page' => $page, 'tabs' => $tabs, 'message' => session('message')]) !!}</script>
</body>
</html>
