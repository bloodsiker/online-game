<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>{{ __('Аукцион') }}</title><link rel="stylesheet" href="{{ asset('css/main.css') }}">
@include('partials.image-tabs-fix')
@include('interface::partials.game-translations')
{!! $playerStatsScript !!}
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script><script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
@vite('resources/js/auction/app.js')
@include('item::partials.socket-styles')
</head><body><div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div><main id="auction-app"></main><noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ __('Аукцион') }}</a></noscript><script id="auction-data" type="application/json">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => session('message')]) !!}</script></body></html>
