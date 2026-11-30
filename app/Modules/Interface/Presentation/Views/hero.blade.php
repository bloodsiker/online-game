<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Персонаж') }}</title>
    @include('interface::partials.game-translations')
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('css/hero.css') }}">
    @vite('resources/js/hero/app.js')
</head>
<body>
<div id="hero-app"></div>
<script id="hero-data" type="application/json">{!! \Illuminate\Support\Js::encode($hero) !!}</script>
</body>
</html>
