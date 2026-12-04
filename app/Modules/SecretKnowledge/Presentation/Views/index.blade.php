<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    @include('auth::session-guard')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('secret_knowledge.title') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    {{-- Шрифты для рун и глаголицы в ленте манускрипта (системных шрифтов с этими письменностями часто нет). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Glagolitic&family=Noto+Sans+Runic&display=swap">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <script defer src="{{ asset('js/secret-knowledge.js') }}?v={{ filemtime(public_path('js/secret-knowledge.js')) }}"></script>
    @vite('resources/js/secret-knowledge/app.js')
    <style>
        html, body { min-height: 100%; margin: 0; font-family: Tahoma, Arial, sans-serif; font-size: 11px; color: #000; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .tbl-usi_bg { background: url('/img/bg/tbl-usi_bg.gif') repeat; }
        .brd2-all { border: 1px solid #db9f73; }
        .bg_l { background-image: url('/img/bg/info/bg_l.gif'); }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .pointer, .pointer input { cursor: pointer; }

        .knowledge-summary { margin-bottom: 10px; }
        .knowledge-tab-current, .knowledge-tab-exit { padding: 0 2px 4px; white-space: nowrap; }
        .knowledge-tab-current { background: url('/img/bg/btn/btn-cent2.gif') center top repeat-x; }
        .knowledge-tab-exit { background: url('/img/bg/btn/btn-cent1.gif') center top repeat-x; }
        .knowledge-body { padding: 8px 10px; text-align: center; }
        .knowledge-hint { margin: 0 0 10px; color: #49382d; text-align: center; }
        .upgrade-icon { display: inline-block; width: 60px; height: 60px; padding: 5px 6px 6px; background: url('/main/images/user-reward-frame.png') no-repeat; cursor: pointer; }
        .upgrade-icon img { width: 60px; height: 60px; object-fit: contain; }
        .req-ok { color: #247327 !important; font-weight: bold; }
        .req-fail { color: #a02020 !important; font-weight: bold; }
        .butt1.pointer.disabled { cursor: default; opacity: .5; }
        .butt1.pointer.disabled input { cursor: default; }
        .message { display: inline-block; margin: 0 0 8px; padding: 4px 8px; border: 1px solid #8d2616; color: #8d2616; font-weight: bold; }
        .message.ok { border-color: #247327; color: #247327; }
        .empty-list { padding: 25px; color: #49382d; font-size: 12px; text-align: center; }

        .knowledge-container { width: 100%; table-layout: fixed; border-spacing: 0; }
        .knowledge-container .common-inner-block-tl { background: url('/main/images/common-inner-block-tl.png') no-repeat; }
        .knowledge-container .common-inner-block-tr { background: url('/main/images/common-inner-block-tr.png') no-repeat; }
        .knowledge-container .common-inner-block-bl { background: url('/main/images/common-inner-block-bl.png') no-repeat; }
        .knowledge-container .common-inner-block-br { background: url('/main/images/common-inner-block-br.png') no-repeat; }
        .knowledge-container .common-inner-block-t { background: url('/main/images/common-inner-block-t.png') repeat-x; }
        .knowledge-container .common-inner-block-b { background: url('/main/images/common-inner-block-b.png') repeat-x; }
        .knowledge-container .common-inner-block-l { background: url('/main/images/common-inner-block-l.png') repeat-y; }
        .knowledge-container .common-inner-block-r { background: url('/main/images/common-inner-block-r.png') repeat-y; }
        .knowledge-container .common-inner-block-bg { background: url('/img/bg/bg_l.gif') repeat; padding: 3px; vertical-align: top; }

        .knowledge-card { width: 100%; table-layout: fixed; border-spacing: 0; margin-bottom: 12px; }
        .knowledge-card .gp-frame-tl, .knowledge-card .gp-frame-tr, .knowledge-card .gp-frame-bl, .knowledge-card .gp-frame-br { background: url('/img/bg/common-corners.png') no-repeat; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-t, .knowledge-card .gp-frame-b { background: url('/img/bg/common-tb.png') repeat-x; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-l, .knowledge-card .gp-frame-r { background: url('/img/bg/common-lr.png') repeat-y; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-tl, .knowledge-card .gp-frame-t, .knowledge-card .gp-frame-l { background-position: 0 0; }
        .knowledge-card .gp-frame-tr, .knowledge-card .gp-frame-r { background-position: 100% 0; }
        .knowledge-card .gp-frame-bl, .knowledge-card .gp-frame-b { background-position: 0 100%; }
        .knowledge-card .gp-frame-br { background-position: 100% 100%; }
        .knowledge-card .gp-frame-bg { background: url('/img/bg/common-bg.png') repeat; padding: 10px; }

        .knowledge-card__title { margin: 0 0 14px; font-size: 13px; font-weight: bold; text-align: center; }
        .knowledge-card__row { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: 10px; }
        .knowledge-card__operand { flex: 0 0 80px; width: 80px; min-height: 80px; text-align: center; }
        .knowledge-card__count { display: block; margin-top: 4px; font-weight: bold; white-space: nowrap; }
        .knowledge-card__symbol { flex: 0 0 auto; align-self: flex-start; display: flex; align-items: center; height: 71px; color: #8d2616; font-size: 25px; font-weight: bold; }
        .knowledge-card__text { flex: 1 1 170px; min-width: 150px; max-width: 400px; text-align: left; color: #553e20; line-height: 16px; }
        .knowledge-card__text b { color: #49382d; }
        .knowledge-card__desc { margin-top: 4px; color: #6b513a; font-style: italic; }
        .knowledge-card__text a { text-decoration: none; }
        .knowledge-card__reqs { flex: 0 0 165px; width: 165px; padding: 5px; box-sizing: border-box; text-align: left; background: url('/img/bg/tbl-usi_bg.gif') repeat; border: 2px solid #e3b360; border-radius: 5px; line-height: 16px; }
        .knowledge-card__reqs-title { color: #553e20; font-weight: bold; text-align: center; }
        .knowledge-card__req { display: flex; justify-content: space-between; gap: 6px; }
        .knowledge-card__action { flex: 0 0 auto; min-width: 120px; min-height: 80px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; }
        .knowledge-card__done { display: inline-flex; align-items: center; gap: 5px; padding: 7px 14px; color: #1e5e1e; font-weight: bold; background: #e3f3d9; border: 1px solid #7fa865; border-radius: 14px; box-shadow: inset 0 0 0 1px rgba(255,255,255,.5); }
        .knowledge-card__done::before { content: '✓'; display: inline-flex; align-items: center; justify-content: center; width: 15px; height: 15px; color: #fff; font-size: 10px; font-weight: bold; background: #4c8f2f; border-radius: 50%; }
        .knowledge-inset { width: 100%; margin: 0 auto 12px; border-collapse: separate; border-spacing: 0; }
        .knowledge-inset > tbody > tr:first-child, .knowledge-inset > tbody > tr:last-child { font-size: 0; line-height: 0; }
        .knowledge-inset .common-inset-tl { background: url('/main/images/common-inset-tl.png') no-repeat; }
        .knowledge-inset .common-inset-tr { background: url('/main/images/common-inset-tr.png') no-repeat; }
        .knowledge-inset .common-inset-bl { background: url('/main/images/common-inset-bl.png') no-repeat; }
        .knowledge-inset .common-inset-br { background: url('/main/images/common-inset-br.png') no-repeat; }
        .knowledge-inset .common-inset-t { background: url('/main/images/common-inset-t.png') repeat-x; }
        .knowledge-inset .common-inset-b { background: url('/main/images/common-inset-b.png') repeat-x; }
        .knowledge-inset .common-inset-l { background: url('/main/images/common-inset-l.png') repeat-y; }
        .knowledge-inset .common-inset-r { background: url('/main/images/common-inset-r.png') repeat-y; }
        .knowledge-inset .common-inset-bg { padding: 0; background: #ffffd6; vertical-align: top; }
        .knowledge-rules { padding: 10px 16px 8px; line-height: 1.5; text-align: left; }
        .knowledge-rules__title { margin: 0 0 8px; padding: 0 0 7px; border-bottom: 1px solid #db9f73; color: #461c0b; font-size: 13px; font-weight: bold; }
        .knowledge-rules ol { margin: 0; padding-left: 20px; }
        .knowledge-rules li { margin: 0 0 6px; color: #461c0b; line-height: 1.45; }
        .knowledge-rules li::marker { color: #b8452b; font-weight: bold; }
        .knowledge-section { margin: 4px 0 10px; color: #8d2616; font-size: 12px; font-weight: bold; text-align: center; }
        .study-modal { width: 440px; max-width: calc(100% - 24px); max-height: calc(100% - 24px); margin: auto; padding: 0; border: 0; background: transparent; }
        .study-modal:modal { overscroll-behavior: contain; }
        .study-modal::backdrop { background: rgba(24,18,12,.58); overscroll-behavior: contain; }
        .study-modal__body { width: 100%; }
        button.popup_global_close_btn { border: 0; padding: 0; background-color: transparent; cursor: pointer; }
        .study-script:empty { visibility: hidden; }
        .knowledge-message { min-height: 32px; }
        .study-modal :is(button, input):focus-visible { outline: 2px solid #7d390e; outline-offset: 2px; }
        .study-modal__content { padding: 12px 18px 8px; color: #5c351d; text-align: center; }
        .study-modal__item { position: relative; width: 72px; height: 71px; margin: 4px auto 10px; background: url('{{ asset('main/images/user-reward-frame.png') }}') no-repeat; }
        .study-modal__item img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; }
        .study-modal__message { min-height: 28px; margin: 6px 0; font-weight: bold; line-height: 14px; }
        /* «Манускрипт», который Финко читает вслух: строки на латыни и иврите печатаются по буквам. */
        .study-script { height: 34px; margin: 0 4px 6px; overflow: hidden; padding: 4px 8px; border: 1px solid #d8b781; border-radius: 4px; background: rgba(255, 248, 225, .7); box-shadow: inset 0 1px 3px rgba(92, 53, 29, .25); color: #6b3f1d; font: 13px/26px Georgia, 'Times New Roman', 'Noto Sans Runic', 'Noto Sans Glagolitic', serif; white-space: nowrap; text-overflow: clip; }
        .study-script[data-italic='1'] { font-style: italic; }
        .study-script:is([lang=ar], [lang=he], [lang=sa]) { font-size: 15px; }
        .study-script:is([lang=non], [lang=cu]) { font-size: 14px; letter-spacing: .5px; }
        .study-script::after { content: '▌'; margin-inline-start: 1px; color: #8d2616; font-style: normal; animation: study-caret .8s steps(1) infinite; }
        @keyframes study-caret { 50% { opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .study-script::after { animation: none; } }
        .study-modal__message.is-found { color: #247327; }
        .study-modal__actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; min-height: 38px; margin-top: 10px; }
        .study-progress { position: relative; height: 31px; margin: 4px 0 8px; overflow: hidden; }
        .study-progress__bg { height: 27px; margin: 2px 5px 0; overflow: hidden; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -54px repeat-x; }
        .study-progress__fill { width: 0; height: 27px; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -27px repeat-x; }
        .study-progress__border { position: absolute; inset: 0; height: 31px; pointer-events: none; }
        .study-progress__border::before, .study-progress__border::after { content: ''; position: absolute; top: 0; width: 20px; height: 31px; background: url('{{ asset('img/progressbar/progress-bar-1-border.png') }}') no-repeat; }
        .study-progress__border::before { left: 0; }
        .study-progress__border::after { right: 0; background-position: 0 -31px; }
        .study-progress__center { position: absolute; inset: 0 20px; background: url('{{ asset('img/progressbar/progress-bar-1-border.png') }}') 0 -62px repeat-x; }
        .study-progress__text { position: absolute; inset: 0; line-height: 31px; font-weight: bold; color: #fff; text-shadow: 0 1px 2px #321a11; }
    </style>
</head>
<body>
@php
    $page['initialMessage'] = $errors->first() ?: session('message');
    $page['initialError'] = $errors->any();
@endphp
<div id="secret-knowledge-app"></div>
<script id="secret-knowledge-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
{!! $itemTooltipScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body>
</html>
