<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Взлом замка") }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @vite('resources/js/chest/app.js')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <style>
        body { margin: 0; padding: 12px; color: #955c4a; background: #ead8bc; font: 11px Tahoma, Arial, sans-serif; }
        .lock-frame { max-width: 520px; margin: 0 auto; }
        .lock-panel { width: 100%; border-collapse: collapse; border-spacing: 0; }
        .gp-frame-tl, .gp-frame-tr, .gp-frame-bl, .gp-frame-br { background: url('/img/bg/common-corners.png') no-repeat; font-size: 0; line-height: 0; }
        .gp-frame-t, .gp-frame-b { background: url('/img/bg/common-tb.png') repeat-x; font-size: 0; line-height: 0; }
        .gp-frame-l, .gp-frame-r { background: url('/img/bg/common-lr.png') repeat-y; font-size: 0; line-height: 0; }
        .gp-frame-tl { background-position: 0 0; }
        .gp-frame-tr { background-position: 100% 0; }
        .gp-frame-bl { background-position: 0 100%; }
        .gp-frame-br { background-position: 100% 100%; }
        .gp-frame-b { background-position: 0 100%; }
        .gp-frame-r { background-position: 100% 0; }
        .gp-frame-bg { padding: 12px 18px; background: url('/img/bg/common-bg.png'); text-align: center; }
        .lock-chest { text-align: center; }
        .lock-icon { display: inline-block; width: 60px; height: 60px; padding: 5px 6px 6px; background: url('{{ asset('main/images/user-reward-frame.png') }}') no-repeat; }
        .lock-icon img { width: 60px; height: 60px; object-fit: contain; }
        .lock-name { color: #651a0c; font-size: 14px; font-weight: bold; }
        .lock-stats { margin-top: 4px; color: #5c4a37; line-height: 1.55; }
        .lockpick-choice { max-width: 430px; margin: 9px auto 0; padding: 7px 9px; border: 1px solid #c29a69; background: rgba(255, 242, 215, .62); text-align: center; }
        .lockpick-choice__title { margin-bottom: 6px; color: #5d230e; font-weight: bold; }
        .lockpick-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; }
        .lockpick-card { position: relative; width: 62px; height: 62px; padding: 3px; color: #5b321d; border: 1px solid #b98b55; background: rgba(255, 246, 222, .92); box-shadow: inset 0 0 5px rgba(112, 65, 25, .18); cursor: pointer; font: 10px Tahoma, Arial, sans-serif; }
        .lock-frame :is(input, button, a):focus-visible { outline: 2px solid #7d390e; outline-offset: 2px; }
        .lockpick-card:hover { border-color: #7f4b20; background: #fff8e7; }
        .lockpick-card.selected { border: 2px solid #7d390e; padding: 2px; background: #f5ddb1; box-shadow: 0 0 5px rgba(91, 42, 10, .55), inset 0 0 5px rgba(112, 65, 25, .2); }
        .lockpick-card.unavailable { cursor: default; background: rgba(220, 211, 193, .8); }
        .lockpick-card.unavailable > img, .lockpick-card.unavailable > .lockpick-card__count { opacity: .42; filter: grayscale(.85); }
        .lockpick-card img { display: block; width: 54px; height: 54px; margin: 0 auto; object-fit: contain; }
        .lockpick-card__count { position: absolute; top: 3px; right: 4px; padding: 0 2px; color: #fff; background: rgba(67, 35, 14, .8); font-weight: bold; }
        .lock-difficulty { font-weight: bold; text-shadow: 0 1px rgba(255,255,255,.65); }
        .lock-difficulty--easy { color: #287a32; }
        .lock-difficulty--medium { color: #9b7300; }
        .lock-difficulty--hard { color: #b0520b; }
        .lock-difficulty--very-hard { color: #a11c16; }
        .lock-warning { margin-top: 10px; padding: 6px 8px; color: #762116; border: 1px solid #d0a472; background: rgba(255, 239, 213, .72); }
        .lock-progress { display: none; margin-top: 12px; }
        .lock-progress.active { display: block; }
        .lock-progress-label { margin-bottom: 2px; color: #5c4a37; font-weight: bold; }
        .rep-progress-bar { position: relative; width: 100%; height: 31px; margin: 4px 0 6px; overflow: hidden; }
        .rep-progress-bar__bg { height: 27px; margin: 2px 5px 0; overflow: hidden; border-radius: 5px; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -54px repeat-x; }
        .rep-progress-bar__fill { width: 0; height: 27px; margin-right: auto; margin-left: 0; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -27px repeat-x; transform-origin: left center; }
        .rep-progress-bar__border { position: absolute; top: 0; left: 0; width: 100%; height: 31px; }
        .rep-progress-bar__border-left, .rep-progress-bar__border-right, .rep-progress-bar__border-center { height: 31px; background: url('{{ asset('img/progressbar/progress-bar-1-border.png') }}') no-repeat; }
        .rep-progress-bar__border-left, .rep-progress-bar__border-right { position: absolute; top: 0; width: 20px; }
        .rep-progress-bar__border-left { left: 0; }
        .rep-progress-bar__border-right { right: 0; background-position: 0 -31px; }
        .rep-progress-bar__border-center { margin: 0 20px; background-position: 0 -62px; background-repeat: repeat-x; }
        .rep-progress-bar__text { position: absolute; top: 0; left: 0; width: 100%; color: #fff; font-size: 11px; font-weight: bold; line-height: 31px; text-align: center; text-shadow: -1px 0 2px #444, 0 1px 2px #444, 1px 0 2px #444, 0 -1px 2px #444; }
        .lock-actions { margin-top: 12px; text-align: center; }
        .lock-actions .butt1 input { min-width: 150px; }
        .lock-result { color: #5c351d; text-align: center; }
        .lock-result.visible { margin-top: 10px; }
        .lock-result-block { padding: 8px; border: 1px solid #d0a472; background: rgba(255, 240, 208, .8); }
        .lock-result-block + .lock-result-block { margin-top: 7px; }
        .lock-result-title { color: #5d230e; font-weight: bold; }
        .lock-loot-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px; margin-top: 7px; }
        .lock-loot-item { position: relative; display: block; width: 72px; height: 71px; cursor: pointer; background-image: url('{{ asset('main/images/user-reward-frame.png') }}'); background-size: 72px 71px; background-repeat: no-repeat; }
        .lock-loot-item img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; object-fit: contain; }
        .lock-loot-count { position: absolute; right: 5px; bottom: 4px; z-index: 1; min-width: 14px; padding: 0 2px; color: #fff; background: rgba(55, 25, 8, .82); font-weight: bold; line-height: 14px; text-align: center; }
        .lock-effect-card { position: relative; display: inline-flex; align-items: center; gap: 8px; margin-top: 7px; padding: 5px 9px; border: 1px solid #b88955; background: rgba(247, 221, 179, .8); text-align: left; }
        .lock-effect-card img { width: 40px; height: 40px; object-fit: contain; }
        .lock-effect-tooltip { position: absolute; z-index: 5; bottom: calc(100% + 6px); left: 50%; display: none; width: 230px; padding: 7px 9px; color: #f5e5bd; border: 1px solid #5f3a20; background: rgba(45, 26, 15, .96); box-shadow: 0 2px 7px rgba(0, 0, 0, .45); transform: translateX(-50%); text-align: left; }
        .lock-effect-card:hover .lock-effect-tooltip { display: block; }
        .lock-effect-tooltip b, .lock-effect-tooltip span { display: block; }
        .lock-effect-tooltip span { margin-top: 4px; color: #dcc9a8; }
        .lock-damage-block { color: #8f1710; border-color: #c77a68; background: rgba(248, 211, 194, .82); font-weight: bold; }
        .lock-no-lockpick { margin-top: 7px; color: #8f1710; font-weight: bold; }
        .lock-links { margin-top: 12px; text-align: center; }
        .lock-links a { color: #5f190d; }
        @if(request()->boolean('modal'))
        body { padding: 0; background: transparent; }
        .lock-frame { max-width: none; }
        .lock-links { display: none; }
        @endif
    </style>
</head>
<body>
@php
    $item = $page['item'];
    $attempt = $page['attempt'];
    $chestPage = [
        'name' => (string) $item->itemInfo->name,
        'image' => (string) $item->itemInfo->image,
        'source' => $page['source'],
        'skillLevel' => $page['skillLevel'],
        'requiredSkill' => $page['requiredSkill'],
        'difficulty' => $page['difficulty'],
        'lockpicks' => $page['lockpicks'],
        'selectedLockpickId' => $page['selectedLockpickId'],
        'competitors' => $page['competitors'],
        'attempt' => $attempt ? [
            'started_at' => $attempt->started_at->toIso8601String(),
            'completes_at' => $attempt->completes_at->toIso8601String(),
        ] : null,
        'serverTimeMs' => now()->getTimestampMs(),
        'modal' => request()->boolean('modal'),
        'backpackUrl' => route('backpack'),
        'locationUrl' => route('location'),
        'urls' => [
            'start' => route('items.lockpick.start', ['id' => $item->id]),
            'complete' => route('items.lockpick.complete', ['id' => $item->id]),
            'cancel' => route('items.lockpick.cancel', ['id' => $item->id]),
        ],
    ];
@endphp
<div id="chest-app" data-mode="lockpicking"></div>
<script id="chest-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($chestPage) !!}</script>
{!! $itemTooltipScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body>
</html>
