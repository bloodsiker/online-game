<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page['kind'] === 'rules' ? __('festival.rules_title') : __('festival.title') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    {{-- Шрифты для рун и глаголицы в ленте манускрипта (системных шрифтов с этими письменностями часто нет). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Glagolitic&family=Noto+Sans+Runic&display=swap">
    @include('festival::partials.styles')
<meta name="csrf-token" content="{{ csrf_token() }}">
@include('interface::partials.game-translations')
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/festival/app.js')
</head>
<body><div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
<div id="festival-app"></div>
<script type="application/json" id="festival-data">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => $errors->first() ?: session('message'), 'initialError' => $errors->any()]) !!}</script>
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body></html>
