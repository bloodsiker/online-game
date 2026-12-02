<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['npc']['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/npc/app.js')
</head>
<body>
<div id="npc-page-app"></div>
<script id="npc-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
