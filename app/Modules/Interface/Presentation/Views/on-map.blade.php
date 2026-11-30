<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Карта') }}</title>
    <link rel="stylesheet" href="{{ asset('css/map-grid.css') }}?v={{ filemtime(public_path('css/map-grid.css')) }}">
    @vite('resources/js/map-frame/app.js')
</head>
<body>
<div id="map-frame-app"></div>
<script id="map-frame-data" type="application/json">{!! \Illuminate\Support\Js::encode($mapFrame) !!}</script>
</body>
</html>
