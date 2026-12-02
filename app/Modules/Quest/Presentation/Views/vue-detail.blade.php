<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['quest']['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/quests/app.js')
</head>
<body>
<div id="quest-detail-app"></div>
<script id="quest-detail-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
