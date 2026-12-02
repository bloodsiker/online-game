<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Реферальная программа') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            color: #955c4a;
            font-family: Tahoma, Arial, sans-serif;
            font-size: 11px;
            background: url({{ asset('img/bg/bgg.gif') }});
        }

        a, a:link, a:visited, a:active { color: #5a1f00; text-decoration: none; }
        a:hover { color: #8b2f00; text-decoration: underline; }

        /* Вертикальные отступы ячеек, как p4v на проде */
        .p4v, .p4v td {
            padding-top: 4px;
            padding-bottom: 4px;
        }

        .brd2, .brd2 td { border: 1px solid #db9f73; }
        .step_info_awards { width: 100%; border: 1px #e3b766 solid; background: #ffedbcc4; }
        .artifact-table { display: inline-table; vertical-align: middle; margin: 1px; }
        .artifact-table td { width: 59px; height: 59px; cursor: pointer; position: relative; border: none !important; padding: 0 !important; }
        .bpdig {
            border: solid 1px #6f4a24 !important; background-color: #6e534c !important;
            min-width: 34px !important; height: 12px !important; color: #f6d9a6 !important;
            font-weight: bold !important; margin: 2px !important; text-align: center !important;
            font-size: 10px; position: absolute; bottom: 0; left: 0;
        }
        .black, .black * { color: #2f1f0b; }

        .ref-page { padding: 8px 10px; }

        .ref-window { margin-bottom: 10px; }

        .ref-link-input {
            width: 100%;
            box-sizing: border-box;
            font: normal 9pt Tahoma;
            color: #461c0b;
            border-radius: 3px;
            border: 1px solid #a86d4d;
            background: #fdfde3;
            padding: 3px 6px;
            cursor: pointer;
        }

        .online-dot, .offline-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-right: 3px;
            box-shadow: 0 0 0 1px rgba(66, 45, 15, .3);
        }
        .online-dot { background: #2a9a00; }
        .offline-dot { background: #9c8d78; }

        .user_offline, .user_offline * { color: #857767; }

        .ref-note {
            padding: 6px 2px 0;
            line-height: 1.45;
            text-align: left;
        }
        .ref-note b { color: #461c0b; }

        .ref-empty {
            padding: 10px;
            text-align: center;
            color: #857767;
        }
    </style>
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
@vite('resources/js/referral/app.js')
<style>#referral-app { height:100%; }</style>
</head>
<body><div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001;left:0;top:0"></div><div id="referral-app"></div>
<script type="application/json" id="referral-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body></html>
