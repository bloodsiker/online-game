<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page['npc']['name'] }} - {{ $page['node']['title'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @vite('resources/js/npc-dialogue/app.js')
</head>
<body>
<div id="npc-dialogue-app"></div>
<script id="npc-dialogue-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
