<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('premium.title') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/premium.css') }}?v={{ filemtime(public_path('css/premium.css')) }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/premium/app.js')
</head><body class="premium-page">
@include('premium_shop::_nav', ['activeMenu' => 'premium'])
<div id="game-page-app"></div>
<noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ __('premium.title') }}</a></noscript>
<script id="game-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($payload) !!}</script>
</body></html>
