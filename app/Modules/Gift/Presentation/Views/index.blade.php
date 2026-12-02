<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    <title>{{ __('gift.page_title', ['name' => $user->name]) }} — {{ __('homepage.game_name') }}</title>
    @include('partials.favicons')
    <style>
        body { margin: 0; padding: 16px; background: #f1dcab; color: #6c382c; font: 12px Tahoma, Arial, sans-serif; }
        .gifts-page { max-width: 760px; margin: 0 auto; }
        .gifts-page h1 { margin: 0 0 6px; color: #8b2000; font: bold 18px Georgia, serif; text-align: center; }
        .gifts-page__back { display: block; margin-bottom: 12px; text-align: center; }
        .gifts-page__back a, .gifts-page nav a { color: #8b2000; }
        .gifts-page nav { margin-top: 12px; text-align: center; }
    </style>
    @include('gift::partials.styles')
    @include('gift::partials.tooltip-assets')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/gifts/app.js')
</head>
<body>
<div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
<div id="gifts-app"></div>
<script type="application/json" id="gifts-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body></html>
