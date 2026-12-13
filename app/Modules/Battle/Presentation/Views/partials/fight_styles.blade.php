<link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
<style>
    /* ===== Панель действий (левая) ===== */
    .fight-window { margin-bottom: 6px; }
    .fight-window .tbl-usi_bg { min-width: 208px; }
    .fight-body { padding: 8px 6px 10px; }

    .battle-layout {
        display: flex;
        align-items: flex-start;
        width: 100%;
        min-height: 100%;
        box-sizing: border-box;
    }
    .battle-col-participants {
        flex: 0 0 320px;
        width: 320px;
        min-width: 320px;
        max-width: 320px;
        margin-left: auto;
        padding: 10px;
        box-sizing: border-box;
    }
    .battle-col-actions {
        flex: 0 0 auto;
        width: max-content;
        padding: 10px;
        box-sizing: border-box;
    }
    .battle-col-log {
        flex: 0 1 auto;
        width: auto;
        min-width: 0;
        padding: 10px;
        box-sizing: border-box;
        overflow-wrap: anywhere;
    }
    .battle-col-finished { flex: 1 1 auto; padding: 10px; }

    .fight-act {
        color: #553987;
        font-weight: bold;
        font-size: 11px;
        text-align: center;
        white-space: nowrap;
        text-shadow: 0 1px 0 rgba(255, 245, 220, .85);
    }
    .fight-act button { width: 158px; white-space: nowrap; }
    .fight-act-flee { margin-top: 8px; }

    .fight-spell-label {
        margin: 8px 0 4px;
        color: #553987;
        font-size: 11px;
        font-weight: bold;
        text-align: center;
        text-shadow: 0 1px 0 rgba(255, 245, 220, .85);
    }

    .fight-mana {
        display: inline-block;
        min-width: 14px;
        margin-left: 4px;
        padding: 0 4px;
        color: #eef5ff !important;
        font-size: 10px;
        font-weight: normal;
        text-align: center;
        vertical-align: 1px;
        border: 1px solid #6d84c1;
        border-radius: 8px;
        background: linear-gradient(to bottom, #254baf, #132a71);
        box-shadow: inset 0 1px 0 rgba(194, 218, 255, .35);
    }

    .fight-key {
        display: inline-block;
        min-width: 14px;
        margin-left: 4px;
        padding: 0 4px;
        color: #6c382c !important;
        font-size: 10px;
        font-weight: bold;
        text-align: center;
        vertical-align: 1px;
        border: 1px solid #baa276;
        border-radius: 4px;
        background: #f9e4ab;
    }

    /* Полосы HP/MP игрока — классы обновляются скриптом, не переименовывать */
    .act-stats { margin-top: 8px; padding-top: 6px; border-top: 1px solid #DB9F73; }
    .act-stat-row { display: flex; align-items: center; gap: 5px; margin-bottom: 4px; }
    .act-stat-label { width: 56px; flex-shrink: 0; color: #955c4a; font-size: 11px; }
    .act-stat-bar {
        flex: 1;
        min-width: 56px;
        height: 9px;
        padding: 1px;
        overflow: hidden;
        background: #6e534c;
        border: 1px solid #6f4a24;
        box-shadow: inset 0 1px 3px rgba(36, 18, 4, .65);
        box-sizing: border-box;
    }
    .act-stat-hp { height: 100%; background: linear-gradient(to bottom, #ff6a4a, #c11c05 55%, #8a1200); }
    .act-stat-mp { height: 100%; background: linear-gradient(to bottom, #6aa6ff, #1d55c1 55%, #10307a); }
    .act-stat-val { min-width: 46px; color: #461c0b; font-size: 10px; font-weight: bold; text-align: right; white-space: nowrap; }

    /* ===== Панель участников боя (правая) ===== */
    .bp-wrap { min-width: 165px; padding: 2px 2px 6px; font-size: 11px; }

    .bp-sec {
        margin: 4px 0 2px;
        padding: 2px 4px 3px;
        font-size: 11px;
        font-weight: bold;
        border-bottom: 1px solid #DB9F73;
        text-shadow: 0 1px 0 rgba(255, 244, 214, .8);
        white-space: nowrap;
    }
    .bp-sec-enemy { color: #BA0000; }
    .bp-sec-ally { color: #1a6a1a; margin-top: 10px; }

    .bp-unit { padding: 3px 4px; border-bottom: 1px solid #EDD5C3; white-space: nowrap; }
    .bp-unit-target {
        background: url({{ asset('img/bg/bg_l.gif') }});
        border-left: 2px solid #BA0000;
        padding-left: 3px;
    }
    .bp-target-arrow { color: #BA0000; font-size: 10px; margin-right: 2px; }
    .bp-target-image {
        display: block;
        margin: 5px auto;
        text-align: center;
    }
    .bp-target-image img {
        display: inline-block;
        width: 100%;
        object-fit: contain;
        border: 1px solid #9e6c50;
        background: rgba(255, 255, 255, .2);
        box-sizing: border-box;
    }

    .bp-effects { display: flex; flex-wrap: wrap; gap: 3px; margin: 3px 0 1px; padding: 0; list-style: none; white-space: normal; }
    .bp-effect { position: relative; flex: 0 0 24px; width: 24px !important; max-width: 24px; height: 24px; margin: 0; padding: 0; box-sizing: border-box; border: 1px solid; border-radius: 3px; background: rgba(255, 255, 255, .35); cursor: help; }
    .bp-effect-buff { border-color: #2e7d32; }
    .bp-effect-debuff { border-color: #ba0000; }
    .bp-effects .bp-effect img { display: block; width: 22px !important; height: 22px !important; max-width: 22px; object-fit: contain; border: 0; border-radius: 2px; }
    .bp-effect-noimg { display: block; line-height: 22px; text-align: center; font-weight: bold; color: #5a1f00; }
    .bp-effect-time { position: absolute; left: -1px; width: 24px; box-sizing: border-box; overflow: hidden; bottom: -9px; font-size: 8px; line-height: 9px; text-align: center; color: #fff; background: rgba(60, 25, 5, .85); border-radius: 2px; pointer-events: none; }
    .bp-effect-stacks { position: absolute; top: -3px; right: -3px; min-width: 9px; padding: 0 2px; font-size: 8px; line-height: 10px; color: #fff; background: #7d390e; border-radius: 5px; text-align: center; pointer-events: none; }
    .bp-effects { margin-bottom: 9px; }
    /* Тултип как у эффектов героя (hero.css .effect-tooltip) */
    .bp-effect-tooltip { position: fixed; z-index: 10; left: 0; top: 0; width: max-content; max-width: min(220px, calc(100vw - 12px)); max-height: calc(100vh - 12px); overflow-y: auto; padding: 6px 8px; border: 1px solid #9e6228; border-radius: 4px; background: linear-gradient(180deg, #fff0ca, #e8bd7d); box-shadow: 0 2px 7px rgba(32, 14, 3, .55), inset 0 0 0 1px rgba(255, 255, 255, .55); color: #4b2109; font-size: 10px; line-height: 1.25; text-align: left; white-space: normal; pointer-events: none; opacity: 0; visibility: hidden; transform: translateY(4px); transition: opacity .14s ease, transform .14s ease, visibility .14s; }
    .bp-effect:hover .bp-effect-tooltip, .bp-effect:focus-within .bp-effect-tooltip { opacity: 1; visibility: visible; transform: translateY(0); }
    .bp-effect:focus-visible { outline: 2px solid #7d390e; outline-offset: 1px; }
    .bp-effect-tooltip-name { display: block; font-weight: bold; color: #6a2d0c; }
    .bp-effect-tooltip-description { display: block; margin-top: 2px; }
    .bp-effect-tooltip-duration { display: block; margin-top: 3px; color: #8b4a19; font-weight: bold; }
    .bp-unit-name a { color: #5a1f00; }
    .bp-unit-name a:hover { color: #8b2f00; }
    .bp-unit-name a.color-red { color: #BA0000; font-weight: bold; }
    .bp-unit-lvl { color: #857767; font-size: 10px; margin-left: 3px; }
    .bp-unit-time { color: #857767; font-size: 10px; margin-left: 4px; }

    .bp-hp-row { display: flex; align-items: center; gap: 4px; margin-top: 2px; }
    .bp-hp-bar {
        flex: 1;
        min-width: 56px;
        height: 7px;
        padding: 1px;
        overflow: hidden;
        background: #6e534c;
        border: 1px solid #6f4a24;
        box-shadow: inset 0 1px 2px rgba(36, 18, 4, .6);
        box-sizing: border-box;
    }
    .bp-hp-fill { height: 100%; background: linear-gradient(to bottom, #ff6a4a, #c11c05 55%, #8a1200); }
    .bp-hp-fill.hp-high { background: linear-gradient(to bottom, #ff6a4a, #c11c05 55%, #8a1200); }
    .bp-hp-fill.hp-mid  { background: linear-gradient(to bottom, #ffc36a, #d97806 55%, #9a5200); }
    .bp-hp-fill.hp-low  { background: linear-gradient(to bottom, #d24a35, #7c0d00 55%, #4d0800); }
    .bp-hp-fill.hp-ally { background: linear-gradient(to bottom, #7ec24a, #2f8212 55%, #1d5407); }
    .bp-mp-fill { height: 100%; background: linear-gradient(to bottom, #6aa6ff, #1d55c1 55%, #10307a); }
    .bp-hp-text { min-width: 52px; color: #857767; font-size: 9px; text-align: right; white-space: nowrap; }

    .bp-footer {
        margin-top: 8px;
        padding-top: 5px;
        border-top: 1px solid #DB9F73;
        font-size: 10px;
        text-align: center;
    }
    .bp-footer a { color: #5a1f00; font-weight: bold; }
    .bp-footer a:hover { color: #8b2f00; }

    .bp-hits-card {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-top: 8px;
        padding: 4px 7px;
        border: 1px solid #DB9F73;
        border-radius: 4px;
        background: #fff8ec url({{ asset('img/bg/bg_l.gif') }});
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .5), 0 1px 2px rgba(60, 30, 10, .15);
    }
    .bp-hits-icon { font-size: 11px; line-height: 1; }
    .bp-hits-label { flex: 1; color: #5a1f00; font-size: 10px; font-weight: bold; white-space: nowrap; text-align: left; }
    .bp-hits-value {
        min-width: 18px;
        padding: 1px 6px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: bold;
        color: #fff8ec;
        text-align: center;
        text-shadow: 0 1px 1px rgba(0, 0, 0, .35);
    }
    .bp-hits-ok .bp-hits-value { background: linear-gradient(to bottom, #7ec24a, #2f8212 55%, #1d5407); border: 1px solid #1d5407; }
    .bp-hits-low .bp-hits-value { background: linear-gradient(to bottom, #ffc36a, #d97806 55%, #9a5200); border: 1px solid #7a4100; }
    .bp-hits-empty .bp-hits-value { background: linear-gradient(to bottom, #d24a35, #a02020 55%, #6e1515); border: 1px solid #6e1515; }
    .bp-hits-empty { opacity: .85; }
</style>
