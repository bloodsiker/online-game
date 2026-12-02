<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.image-tabs-fix')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('interface::partials.game-translations')
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/clan-structures/app.js')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $structure->name }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        * { font-family: Tahoma, Geneva, sans-serif; font-size: 11px; }
        body { margin: 0; color: #461c0b; }
        a, a:link, a:visited, a:active { text-decoration: none; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .w100 { width: 100%; }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p6h, .p6h td { padding-left: 6px; padding-right: 6px; }
        .p6v, .p6v td { padding-top: 6px; padding-bottom: 6px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .brd2-all { border: 1px solid #DB9F73; }
        .brd2, .brd2 td { border: 1px solid #DB9F73; }
        .bg_l { background-image: url(/img/bg/info/bg_l.gif); }
        .pointer, .pointer input { cursor: pointer; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .grnn { color: #114d01 !important; }
        .redd { color: #a02020 !important; }

        .message-bar { margin-bottom: 8px; padding: 5px 9px; border: 1px solid; font-weight: bold; }
        .message-bar.success { color: #247327; border-color: #8eaa78; background: #eaf6df; }
        .message-bar.error { color: #a02020; border-color: #DB9F73; background: #fdeee9; }

        .section-title {
            display: block;
            box-sizing: border-box;
            width: 100%;
            margin: 10px 0 6px;
            padding: 4px 8px;
            border: 1px solid #c49485;
            background: #f3d6b7 url(/img/bg/info/bg_l.gif) repeat;
            color: #955c4a;
            font-weight: bold;
            font-size: 11px;
            line-height: 14px;
            text-align: left;
        }
        .section-title:first-child { margin-top: 0; }

        .empty-state {
            margin-bottom: 7px;
            padding: 7px 9px;
            border: 1px solid #DB9F73;
            background: #fff8ec url(/img/bg/info/bg_l.gif) repeat;
            color: #955c4a;
            font-style: italic;
        }

        .info-bar { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; }
        .info-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border: 1px solid #DB9F73;
            border-radius: 3px;
            background: #fff8ec url(/img/bg/info/bg_l.gif) repeat;
            color: #461c0b;
        }
        .info-pill .lbl { color: #955c4a; }

        .boss-card {
            margin-bottom: 10px;
            padding: 8px 10px;
            border: 1px solid #DB9F73;
            background: #fffbd6 url(/img/bg/info/bg_l.gif) repeat;
        }
        .boss-card .boss-name {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 12px;
            color: #461c0b;
        }
        .boss-card .boss-hp-numbers { color: #a02020; }
        .hpbar { height: 15px; background: #3a0d0d; border: 1px solid #000; border-radius: 3px; overflow: hidden; margin-bottom: 7px; }
        .hpbar > div { height: 100%; background: linear-gradient(#e74c3c, #922b21); transition: width .4s ease; }
        .boss-card .boss-sub-info { display: flex; flex-wrap: wrap; gap: 10px; color: #666; }
        .boss-card .boss-sub-info .lbl { color: #955c4a; }

        .action-row { margin-bottom: 10px; }

        table.history-tbl { border-top: 1px solid #DB9F73; border-left: 1px solid #DB9F73; border-collapse: separate; width: 100%; margin-bottom: 10px; }
        .history-tbl td, .history-tbl th { border-right: 1px solid #DB9F73; border-bottom: 1px solid #DB9F73; height: 22px; padding: 3px 6px; color: #461c0b; vertical-align: middle; }
        .history-tbl th { color: #955c4a; white-space: nowrap; background: #f3d6b7 url(/img/bg/info/bg_l.gif) repeat; }
        .history-tbl tr.bg_l td { background-image: url(/img/bg/info/bg_l.gif); }
        .history-tbl tr.me-row td { background-image: url(/img/bg/bg_l3.gif); cursor: pointer; }
        .history-tbl a { color: #461c0b; text-decoration: underline dotted; }
        .history-tbl a:hover { color: #a02020; }

        .rank-cell { text-align: center; width: 28px; color: #955c4a; font-weight: bold; }
        .rank-cell.rank-1 { color: #a0790a; }
        .rank-cell.rank-2 { color: #6b6b6b; }
        .rank-cell.rank-3 { color: #8a5a2a; }

        .player-cell { white-space: nowrap; }
        .player-row { display: inline-flex; align-items: center; gap: 5px; }
        .player-row .icon-link { display: inline-flex; align-items: center; flex: 0 0 auto; }
        .player-row .icon-link img { display: block; }
        .player-row .player-name { display: inline-flex; align-items: center; flex: 0 0 auto; }
        .player-row .me-badge { flex: 0 0 auto; margin-left: 1px; }

        .reward-badge { font-weight: bold; }
        .reward-badge.given { color: #114d01; }
        .reward-badge.pending { color: #999; font-weight: normal; }

        .cd-available { color: #114d01; font-weight: bold; }
        .cd-waiting { color: #a05000; }

        .clan-boss-layout { display: flex; gap: 12px; align-items: flex-start; }
        .clan-boss-main { flex: 1 1 auto; min-width: 0; }
        .clan-boss-art {
            flex: 0 0 260px;
            width: 260px;
            height: 260px;
            padding: 17px;
            box-sizing: border-box;
            overflow: hidden;
            background: url({{ asset('main/images/user-reward-frame.png') }}) center / 100% 100% no-repeat;
        }
        .clan-boss-art img { display: block; width: 100%; height: 100%; object-fit: contain; }
        @media (max-width: 760px) {
            .clan-boss-layout { flex-direction: column; }
            .clan-boss-art { flex: 0 0 auto; width: 100%; }
        }
    </style>
</head>
<body leftmargin="0" rightmargin="0"><div id="clan-structure-app" style="display:contents"></div>
<script type="application/json" id="clan-structure-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>

</body></html>
