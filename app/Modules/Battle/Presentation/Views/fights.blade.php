<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Бои') }}</title>
    @vite('resources/js/fights/app.js')
</head>
<body class="regcolor" leftmargin="0" rightmargin="0">
<div id="fights-app"></div>
<script id="fights-data" type="application/json">{!! \Illuminate\Support\Js::encode($fightsPage) !!}</script>
</body>
</html>
