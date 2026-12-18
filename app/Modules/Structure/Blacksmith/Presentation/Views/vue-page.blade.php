<!doctype html>
<html lang="{{ app()->getLocale() }}"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ __('Кузня') }}</title><link rel="stylesheet" href="{{ asset('css/main.css') }}">
@include('item::partials.socket-styles')
@include('partials.image-tabs-fix')
@include('interface::partials.game-translations')
{!! $playerStatsScript !!}
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
@vite('resources/js/blacksmith/app.js')
</head><body>
<div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div>
<main id="blacksmith-app"></main><noscript><a href="{{ request()->fullUrlWithQuery(['plain' => 1]) }}">{{ __('Кузня') }}</a></noscript>
<script id="blacksmith-data" type="application/json">{!! \Illuminate\Support\Js::encode(['initialPage' => $page, 'initialMessage' => session('message'), 'initialUpgradeSuccess' => (bool) session('upgrade_success'), 'initialBreakSuccess' => (bool) session('break_success'), 'initialTransferSuccess' => (bool) session('upgrade_transfer_success'), 'initialRaritySuccess' => (bool) session('rarity_upgrade_success')]) !!}</script>
</body></html>
