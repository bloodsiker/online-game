<!DOCTYPE html><html lang="{{ app()->getLocale() }}"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('payments.order') }} #{{ $order->id }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/premium/order.js')
    <link rel="stylesheet" href="{{ asset('css/main.css') }}"><link rel="stylesheet" href="{{ asset('css/premium.css') }}?v={{ filemtime(public_path('css/premium.css')) }}">
    <style>.payment-receipt{max-width:760px;margin:20px auto}.payment-receipt dl{display:grid;grid-template-columns:1fr 2fr;gap:12px}.payment-receipt dt{font-weight:bold}.payment-receipt dd{margin:0;overflow-wrap:anywhere}.payment-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:18px}.payment-actions form{margin:0}.payment-success{color:#247327;font-weight:bold}</style>
</head><body class="premium-page">
@include('premium_shop::_nav', ['activeMenu' => 'topup'])
<div id="game-page-app"></div>
<script id="game-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($payload) !!}</script>
</body></html>
