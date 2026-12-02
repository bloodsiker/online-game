<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/settings/app.js')
</head>
<body>
    <main id="settings-app"></main>
    <script id="settings-data" type="application/json">{!! \Illuminate\Support\Js::encode(['page' => $page]) !!}</script>
    @if(session('reload_game_after_settings'))
        <script>
            if (window.top !== window) {
                window.top.location.reload();
            } else {
                window.location.replace(@js(route('game')));
            }
        </script>
    @endif
    @if(session('message') && !session('reload_game_after_settings'))
        <script>
            window.parent.showErrorIframe?.(@js(session('message')));
        </script>
    @endif
</body>
</html>
