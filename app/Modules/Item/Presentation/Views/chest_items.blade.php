<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __("Персонаж") }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite('resources/js/chest/app.js')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    <style>
        html { height: 100%; }
        body { height: 100%; margin: 0; color: #000; font-family: Tahoma; font-size: 14px; }
        a { color: #000000; }
        a:hover { color: #353434 }
        .b { background-color: #CEBBAA; }
        .tbgr { background-color: #FADCC2; }
        .l0 { background-color: #FFF8EA; }
        .t0 { background: url({{ asset('img/bg/table-header2.jpg') }}) repeat-x top left; background-color: #EDD5C3; }
        .chest-pickup-form { display: inline; }
        .chest-pickup { border: 0; background: none; padding: 0; color: #000; text-decoration: underline; cursor: pointer; font: inherit; }
        .chest-pickup:disabled { cursor: wait; }
        td.itm { padding: 0px 10px 0px 0px; white-space: nowrap; }
        img.itm { width: 60px; height: 60px; border: 0px; margin: 0px 10px 0px 0px; padding: 0px; vertical-align: middle; border-right: 1px solid #CEBBAA; }
    </style>
</head>
<body>
<div id="chest-app" data-mode="contents"></div>
<script id="chest-page-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
</body>
</html>
