<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $state['name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/item_tooltip.css') }}">
    @include('interface::partials.game-translations')
    @vite('resources/js/item-container/app.js')
    <style>
        .item-container { max-width: 920px; margin: 12px auto; padding: 0 8px; color: #482314; font: 12px Tahoma, sans-serif; }
        .item-container__summary { width: 100%; margin: 8px 0 14px; border: 0; border-spacing: 0; }
        .item-container__summary-content { padding: 7px 10px; color: #5d3b28; text-align: center; }
        .common-inset-tl { background: url({{ asset('main/images/common-inset-tl.png') }}) no-repeat; }
        .common-inset-tr { background: url({{ asset('main/images/common-inset-tr.png') }}) no-repeat; }
        .common-inset-bl { background: url({{ asset('main/images/common-inset-bl.png') }}) no-repeat; }
        .common-inset-br { background: url({{ asset('main/images/common-inset-br.png') }}) no-repeat; }
        .common-inset-t { background: url({{ asset('main/images/common-inset-t.png') }}) repeat-x; }
        .common-inset-b { background: url({{ asset('main/images/common-inset-b.png') }}) repeat-x; }
        .common-inset-l { background: url({{ asset('main/images/common-inset-l.png') }}) repeat-y; }
        .common-inset-r { background: url({{ asset('main/images/common-inset-r.png') }}) repeat-y; }
        .common-inset-bg { background: #ffffd6; }
        .item-container__summary-content h1 { margin: 0 0 4px; font-size: 16px; }
        .item-container__summary-content p { margin: 4px 0 0; }
        .item-container__panels { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; align-items: start; }
        @media (max-width: 560px) { .item-container__panels { grid-template-columns: minmax(0, 1fr); } }
        .item-container__panel { min-width: 0; }
        .item-container__panel-frame { width: 100%; border: 0; border-spacing: 0; table-layout: fixed; }
        .item-container__panel-content { padding: 4px 6px; }
        .item-container__panel h2 { margin: 0 0 8px; color: #762911; font-size: 13px; text-align: center; }
        .item-container__list { margin: 0; padding: 0; list-style: none; }
        .item-container__item { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 7px 0; border-top: 1px solid #e3cfa8; }
        .item-container__picture { display: grid; place-items: center; flex: 0 0 47px; height: 47px; background: url('{{ asset('main/images/user-reward-frame.png') }}') center / 100% 100% no-repeat; }
        .item-container__picture img { width: 39px; height: 39px; object-fit: contain; }
        .item-container__name { flex: 1 1 100px; font-weight: bold; overflow-wrap: anywhere; }
        .item-container__actions { display: flex; gap: 4px; align-items: center; margin: 0; }
        .item-container__actions .cart-amount-input-cont { margin: 0 12px; height: 23px; line-height: 23px; }
        .item-container__actions .cart-amount-input-cont input[type=text] { box-sizing: content-box; width: 34px; margin: 0; }
        .item-container__actions .cart-amount-input-cont .b-input, .item-container__actions .cart-amount-input-cont .b-input__inner { display: block; }
        .item-container__actions .cart-amount-input-cont input[type=text] { display: block; height: 23px; padding: 0; text-align: center; }
        .item-container__actions .arrow { border: 0; padding: 0; }
        .item-container__actions .butt2 button:disabled { cursor: wait; }
        .item-container__fallback-quantity { width: 50px; }
        .item-container__status { min-height: 18px; margin: 0 0 8px; padding: 0 2px; font-weight: bold; opacity: 0; transition: opacity .35s ease; }
        .item-container__status.is-visible { opacity: 1; }
        .item-container__status.grnn { color: #2a7a2a; }
        .item-container__status.redd { color: #a4150c; }
    </style>
</head>
<body>
@php
    $flash = session('container_status') ?: $errors->first();
    $initialStatus = ['text' => $flash, 'error' => $errors->any()];
@endphp
<main class="item-container" id="item-container-root">
    @unless($modal)
        <a href="{{ route('backpack.bag', ['group' => 'main']) }}">« {{ __('item-container.back') }}</a>
    @endunless

    <x-game.inset-frame class="item-container__summary">
        <div class="item-container__summary-content">
            <h1>{{ $state['name'] }}</h1>
            <p><strong id="item-container-capacity"><span data-item-container-fallback>{{ $state['capacity'] }}</span></strong></p>
            <p>{{ $state['allowed'] }}</p>
        </div>
    </x-game.inset-frame>

    <div id="item-container-message">
        <p data-item-container-fallback
           class="item-container__status {{ $errors->any() ? 'redd' : 'grnn' }}{{ $flash ? ' is-visible' : '' }}"
           role="{{ $errors->any() ? 'alert' : 'status' }}">{{ $flash }}</p>
    </div>

    <div class="item-container__panels">
        @foreach($state['panels'] as $id => $panel)
            <section class="item-container__panel" aria-labelledby="item-container-{{ $id }}-heading">
                <x-game.inset-frame class="item-container__panel-frame">
                    <div class="item-container__panel-content">
                        <h2 id="item-container-{{ $id }}-heading">{{ $panel['title'] }}</h2>
                        <div id="item-container-{{ $id }}">
                            <ul class="item-container__list" data-item-container-fallback>
                                @forelse($panel['items'] as $item)
                                    <li class="item-container__item">
                                        <a class="item-container__picture" href="{{ $item['infoUrl'] }}" target="_blank" rel="noopener">
                                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}">
                                        </a>
                                        <span class="item-container__name">{{ $item['name'] }}@if($item['count'] > 1) ×{{ $item['count'] }}@endif</span>
                                        <form class="item-container__actions" action="{{ $item['actionUrl'] }}" method="post">
                                            @csrf
                                            @if($id === 'backpack')
                                                <input type="hidden" name="item_id" value="{{ $item['id'] }}">
                                            @endif
                                            @if($item['count'] > 1)
                                                <input type="number" class="item-container__fallback-quantity" name="quantity"
                                                       min="1" max="{{ $item['count'] }}" value="{{ $item['count'] }}"
                                                       aria-label="{{ $item['quantityLabel'] }}" required>
                                            @else
                                                <input type="hidden" name="quantity" value="1">
                                            @endif
                                            <b class="butt2 pointer"><b><button class="butt2" type="submit">{{ $panel['button'] }}</button></b></b>
                                        </form>
                                    </li>
                                @empty
                                    <li>{{ $panel['empty'] }}</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </x-game.inset-frame>
            </section>
        @endforeach
    </div>
    <div id="item-container-app"></div>
</main>
<script>
    window.itemContainerPage = {
        state: @js($state),
        status: @js($initialStatus),
        modal: @js($modal),
        labels: @js(['decrease' => __('item-container.decrease'), 'increase' => __('item-container.increase'), 'requestError' => __('item-container.network_error')]),
    };
</script>
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
@if(session('hotbar_refresh'))
    <script>window.top.refreshHotbar?.();</script>
@endif
</body>
</html>
