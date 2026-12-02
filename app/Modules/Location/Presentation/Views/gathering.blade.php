<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Добыча ресурсов") }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @vite('resources/js/gathering/app.js')
    <style>
        * { box-sizing: border-box; }
        html, body { min-height: 100%; margin: 0; }
        body { color: #211b14; font: 12px Tahoma, Arial, sans-serif; }
        .gathering-page { margin: 0 auto; }
        .gathering-layout { display: grid; grid-template-columns: minmax(0, 1fr) 275px; gap: 10px; align-items: start; }
        .gathering-frame { border: 2px ridge #9c815b; background: #c8b792; box-shadow: inset 0 0 0 2px #e8ddc4, 0 2px 8px rgba(0, 0, 0, .35); }
        .gathering-frame--map { position: relative; height: 100vh; height: 100dvh; min-height: 360px; overflow: hidden; }
        .gathering-frame-head, .gathering-frame-foot { padding: 6px 9px; border: 1px solid #826c4f; background: linear-gradient(#efe5cf, #cdbb98); }
        .gathering-frame-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .gathering-frame-title { color: #6e160f; font-weight: bold; }
        .gathering-frame-meta { color: #4c4031; font-size: 11px; }
        .gathering-frame-foot { min-height: 31px; border-top: 0; background: #eee3ca; font-size: 11px; }
        .gathering-field-wrap { position: relative; height: 100%; border: 1px solid #7e6b4e; border-top: 0; background: #292a20; }
        .gathering-field { position: relative; width: 100%; height: 100%; overflow: scroll; cursor: grab; scrollbar-color: #826c4f #d6c6a3; scrollbar-width: auto; }
        .gathering-field.is-dragging { cursor: grabbing; user-select: none; }
        .gathering-canvas { position: relative; width: 100%; min-width: 100%; height: 1254px; overflow: hidden; background-position: center; background-size: 100% 100%; }
        .gathering-canvas::before { content: ""; position: absolute; inset: 0; z-index: 1; pointer-events: none; background: linear-gradient(rgba(21,16,10,.03), rgba(21,16,10,.3)); }
        .gathering-help { position: absolute; top: 8px; left: 50%; z-index: 4; transform: translateX(-50%); width: max-content; max-width: calc(100% - 20px); padding: 4px 9px; color: #f7eacb; background: rgba(31,27,22,.82); border: 1px solid rgba(236,214,167,.5); font-size: 10px; text-align: center; }
        .gathering-empty { position: absolute; top: 50%; left: 50%; z-index: 4; transform: translate(-50%, -50%); width: 80%; padding: 12px; color: #f7eacb; background: rgba(31,27,22,.82); border: 1px solid #c5a86d; text-align: center; }
        .gathering-node { position: absolute; z-index: 3; width: 25px; height: 25px; padding: 0; border: 0; border-radius: 50%; transform: translate(-50%, -50%); background: transparent; cursor: pointer; font: inherit; user-select: none; }
        .gathering-node-ring { position: absolute; inset: 0; display: grid; place-items: center; overflow: hidden; border: 2px solid var(--rarity, #d9ba69); border-radius: 50%; background: rgba(13,18,13,.72); box-shadow: 0 0 0 1px rgba(63,43,18,.9), 0 0 7px rgba(255,220,111,.38), inset 0 0 4px rgba(0,0,0,.85); animation: gathering-pulse 2.1s ease-in-out infinite; transition: transform .12s ease; }
        .gathering-node:hover .gathering-node-ring { transform: scale(1.07); filter: brightness(1.15); }
        .gathering-node-icon { width: 16px; height: 16px; object-fit: contain; filter: drop-shadow(0 1px 1px rgba(0,0,0,.8)); }
        .gathering-node-gatherers { position: absolute; top: -7px; right: -7px; z-index: 2; display: none; min-width: 15px; height: 15px; padding: 0 3px; color: #fff7e3; background: #b52e24; border: 1px solid #f0b18a; border-radius: 50%; box-shadow: 0 1px 3px rgba(58,19,12,.55); font-size: 9px; font-weight: 700; line-height: 13px; text-align: center; pointer-events: none; }
        .gathering-node-gatherers:not(:empty) { display: block; }
        .gathering-node.is-active .gathering-node-ring { border-color: #fff0a4; animation: gathering-active-pulse 1.35s ease-in-out infinite; }
        .gathering-node.is-selected .gathering-node-ring { box-shadow: 0 0 0 3px #fff0a4, 0 0 16px rgba(255,220,111,.7), inset 0 0 8px rgba(0,0,0,.85); }
        .gathering-node.is-busy:not(.is-active) .gathering-node-ring { border-color: #be3729; animation: gathering-busy-pulse 1.35s ease-in-out infinite; }
        .gathering-selection { display: flex; align-items: center; gap: 8px; min-height: 54px; }
        .gathering-selection img { width: 48px; height: 48px; object-fit: contain; filter: drop-shadow(0 2px 1px rgba(0,0,0,.45)); }
        .gathering-selection-name { color: #6e160f; font-weight: bold; }
        .gathering-selection-meta { margin-top: 3px; color: #5d5040; font-size: 10px; }
        .gathering-selection.empty { color: #7c6e59; font-style: italic; }
        .gathering-skill-row, .gathering-tooltip-row { display: flex; justify-content: space-between; gap: 8px; }
        .gathering-xp-track { overflow: hidden; border: 1px solid #9d8b68; background: #332c22; box-shadow: inset 0 1px 3px rgba(0,0,0,.75); }
        .gathering-xp-fill { height: 100%; }
        .gathering-xp-track { height: 11px; margin: 5px 0; }
        .gathering-xp-fill { background: linear-gradient(#a5c94d, #708f2b); }
        .gathering-sidebar { display: grid; gap: 10px; }
        .gathering-sidebar .gathering-frame-foot { border-top: 1px solid #826c4f; }
        .gathering-skill { margin-bottom: 9px; }
        .gathering-skill:last-child { margin-bottom: 0; }
        .gathering-skill-level { color: #6e160f; font-weight: bold; }
        .gathering-note { color: #5d5040; font-size: 10px; line-height: 1.35; }
        .gathering-bag { min-height: 42px; margin: 0; padding: 0; list-style: none; }
        .gathering-bag li { display: flex; align-items: center; gap: 5px; padding: 3px 0; border-bottom: 1px dotted #b29e79; }
        .gathering-bag img { width: 20px; height: 20px; object-fit: contain; }
        .gathering-bag-count { margin-left: auto; font-weight: bold; }
        .gathering-bag .empty { color: #7c6e59; font-style: italic; }
        .gathering-tooltip { position: fixed; z-index: 1000; display: none; width: 260px; padding: 2px; color: #461c0b; background: #d8905c; border: 2px ridge #9b562e; box-shadow: 0 4px 12px rgba(50,22,8,.46), inset 0 0 0 1px #ffe2bd; font-size: 10px; pointer-events: none; }
        .gathering-tooltip-inner { padding: 8px; border: 1px solid #c5774b; background: linear-gradient(135deg, #fbd4a4, #f4bb8a); }
        .gathering-tooltip-head { display: flex; align-items: center; gap: 7px; padding-bottom: 6px; border-bottom: 1px solid #d18a5d; }
        .gathering-tooltip-icon { width: 34px; height: 34px; object-fit: contain; filter: drop-shadow(0 2px 1px rgba(83,37,14,.42)); }
        .gathering-tooltip-name { color: #641c08; font-weight: bold; text-shadow: 0 1px #ffe7c7; }
        .gathering-tooltip-rarity { margin-top: 2px; font-size: 9px; font-style: italic; }
        .gathering-tooltip-row { display: flex; justify-content: space-between; gap: 8px; padding: 4px 1px 0; color: #79401f; border-bottom: 1px dotted rgba(136,72,35,.36); }
        .gathering-tooltip-row span:last-child { color: #461c0b; font-weight: bold; text-align: right; }
        .gathering-tooltip-warning { margin-top: 6px; padding: 4px 5px; color: #7a160e; background: rgba(255,232,205,.62); border: 1px solid #b55d45; }
        .gathering-notice { position: absolute; top: 39px; left: 50%; z-index: 4; display: none; width: max-content; max-width: calc(100% - 20px); padding: 5px 9px; color: #5f190d; background: linear-gradient(#ffe2ba, #f4b67f); border: 1px solid #a54c2b; box-shadow: 0 3px 10px rgba(54,25,9,.45); font-size: 11px; line-height: 1.35; text-align: center; transform: translateX(-50%); }
        .gathering-notice.is-error { color: #7c170e; background: linear-gradient(#ffe0cf, #f0a98e); border-color: #a33d2f; }
        .gathering-notice.is-warn { color: #654212; background: linear-gradient(#fff0be, #efc26f); border-color: #a97824; }
        .gathering-modal-overlay { position: absolute; inset: 0; z-index: 20; display: none; background: rgba(24, 18, 12, .58); }
        .gathering-modal { position: absolute; top: 50%; left: 50%; z-index: 21; display: none; width: 460px; max-width: calc(100% - 24px); transform: translate(-50%, -50%); }
        .gathering-modal .popup_global_container { width: 100%; }
        .gathering-modal__content { padding: 12px 18px 8px; color: #5c351d; text-align: center; }
        .gathering-modal__bar { position: relative; width: 100%; height: 31px; margin: 4px 0 8px; overflow: hidden; }
        .gathering-modal__bar-bg { height: 27px; margin: 2px 5px 0; overflow: hidden; border-radius: 5px; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -54px repeat-x; }
        .gathering-modal__bar-fill { width: 0; height: 27px; margin-right: auto; margin-left: 0; background: url('{{ asset('img/progressbar/progress-bar-1-bg.png') }}') 0 -27px repeat-x; transform-origin: left center; }
        .gathering-modal__bar-border { position: absolute; inset: 0 0 auto; width: 100%; height: 31px; }
        .gathering-modal__bar-left, .gathering-modal__bar-right, .gathering-modal__bar-center { height: 31px; background: url('{{ asset('img/progressbar/progress-bar-1-border.png') }}') no-repeat; }
        .gathering-modal__bar-left, .gathering-modal__bar-right { position: absolute; top: 0; width: 20px; }
        .gathering-modal__bar-left { left: 0; }
        .gathering-modal__bar-right { right: 0; background-position: 0 -31px; }
        .gathering-modal__bar-center { margin: 0 20px; background-position: 0 -62px; background-repeat: repeat-x; }
        .gathering-modal__percent { position: absolute; inset: 0; color: #fff; font-size: 11px; font-weight: bold; line-height: 31px; text-align: center; text-shadow: -1px 0 2px #444, 0 1px 2px #444, 1px 0 2px #444, 0 -1px 2px #444; }
        .gathering-modal__error { display: none; margin-top: 9px; padding: 7px 9px; color: #7c170e; border: 1px solid #a33d2f; background: linear-gradient(#ffe0cf, #f0a98e); font-size: 11px; font-weight: bold; line-height: 1.4; text-align: center; }
        .gathering-modal__actions { margin-top: 10px; text-align: center; }
        .gathering-modal__actions .butt1 input { min-width: 150px; }
        @keyframes gathering-pulse { 50% { transform: scale(1.04); } }
        @keyframes gathering-active-pulse { 50% { transform: scale(1.09); box-shadow: 0 0 0 2px rgba(255,240,164,.7), 0 0 13px rgba(255,220,111,.75), inset 0 0 5px rgba(0,0,0,.8); } }
        @keyframes gathering-busy-pulse { 50% { transform: scale(1.08); box-shadow: 0 0 0 2px rgba(220,69,51,.66), 0 0 13px rgba(210,50,36,.76), inset 0 0 5px rgba(0,0,0,.8); } }
        @media (max-width: 760px) { .gathering-layout { grid-template-columns: 1fr; } }
    </style>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body><div id="gathering-app"></div>
<script type="application/json" id="gathering-data">{!! \Illuminate\Support\Js::encode([...get_object_vars($page), 'serverTime' => now()->toIso8601String()]) !!}</script>
</body></html>
