<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Квесты') }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/quests/app.js')
</head>
<body class="regcolor">
<main id="quests-app"></main>
<noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ __('Квесты') }}</a></noscript>
<script id="quests-data" type="application/json">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => session('quest_success') ?: session('quest_error')]) !!}</script>
</body>
</html>
