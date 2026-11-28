<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Добыча ресурсов") }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @vite('resources/js/app.js')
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
<body>
<main class="gathering-page">
    <div class="gathering-layout">
        <section class="gathering-frame gathering-frame--map">
            <div class="gathering-field-wrap">
                <div class="gathering-help">{{ __("Тяните карту или используйте прокрутку · двойной клик — начать добычу") }}</div>
                <div class="gathering-notice" id="gathering-notice" role="status" aria-live="polite"></div>
                <div class="gathering-empty" id="gathering-empty" hidden></div>
                <div class="gathering-field" id="gathering-field" tabindex="0" aria-label="{{ __("Карта сбора ресурсов. Перемещайте её полосами прокрутки или перетаскиванием мышью.") }}">
                    <div class="gathering-canvas" id="gathering-canvas" style="background-image:linear-gradient(to bottom,rgba(25,31,20,.08),rgba(25,31,20,.45)),url('{{ $page->fieldImage ?: asset('prototypes/map.png') }}')">
                        <div id="gathering-nodes"></div>
                    </div>
                </div>
            </div>
            <div class="gathering-modal-overlay" id="gathering-modal-overlay"></div>
            <div class="gathering-modal" id="gathering-modal" role="dialog" aria-modal="true" aria-labelledby="gathering-modal-title">
                <div class="popup_global_container">
                    <div class="popup-top-left">
                        <div class="popup-top-right">
                            <div class="popup-top-center">
                                <div class="popup_global_title" id="gathering-modal-title">{{ __("Добыча ресурса") }}</div>
                            </div>
                        </div>
                        <div class="popup_global_close_btn" id="gathering-modal-close" role="button" tabindex="0" aria-label="{{ __("Отменить добычу") }}"></div>
                    </div>
                    <div class="popup-left-center">
                        <div class="popup-right-center">
                            <div class="popup_global_content" style="padding:8px 12px 3px;">
                                <div class="gathering-modal__content">
                                    <div class="gathering-modal__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="gathering-modal-progress">
                                        <div class="gathering-modal__bar-bg"><div class="gathering-modal__bar-fill" id="gathering-modal-fill"></div></div>
                                        <div class="gathering-modal__bar-border">
                                            <div class="gathering-modal__bar-left"></div>
                                            <div class="gathering-modal__bar-right"></div>
                                            <div class="gathering-modal__bar-center"></div>
                                        </div>
                                        <div class="gathering-modal__percent" id="gathering-modal-percent">0%</div>
                                    </div>
                                    <div class="gathering-modal__error" id="gathering-modal-error" role="alert" aria-live="assertive"></div>
                                    <div class="gathering-modal__actions">
                                        <span class="butt1 pointer"><span><input value="{{ __("Отменить") }}" id="gathering-modal-cancel" type="button" class="grnn"></span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="popup-left-bottom">
                        <div class="popup-right-bottom">
                            <div class="popup-bottom-center"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <aside class="gathering-sidebar">
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ __("Выбранный ресурс") }}</span></header><div class="gathering-frame-foot"><div class="gathering-selection empty" id="gathering-selection">{{ __("Нажмите на ресурс на карте.") }}</div></div></section>
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ __("Мирные профессии") }}</span></header><div class="gathering-frame-foot" id="gathering-professions"></div></section>
            <section class="gathering-frame"><header class="gathering-frame-head"><span class="gathering-frame-title">{{ __("Добыто за этот заход") }}</span></header><div class="gathering-frame-foot"><ul class="gathering-bag" id="gathering-bag"><li class="empty">{{ __("пока ничего") }}</li></ul></div></section>
            <section class="gathering-frame"><div class="gathering-frame-foot gathering-note">{{ __("Предмет выдаётся даже при переполненном рюкзаке. Пока рюкзак перегружен, персонаж не сможет перейти на другую локацию.") }}</div></section>
        </aside>
    </div>
</main>
<div class="gathering-tooltip" id="gathering-tooltip"></div>
@php
    $initialGatheringState = [
        'enabled' => $page->enabled,
        'message' => $page->message,
        'nodes' => $page->nodes,
        'professions' => $page->professions,
        'activeAttempt' => $page->activeAttempt,
        'serverTime' => now()->toIso8601String(),
    ];
@endphp
<script>
(function () {
    'use strict';
    try { window.parent.setMapHiddenForGathering(true); } catch (e) {}
    const urls = { state: @js($page->stateUrl), start: @js($page->startUrl), complete: @js($page->completeUrl), cancel: @js($page->cancelUrl) };
    const mapId = @js($page->mapId);
    const initial = @json($initialGatheringState);
    const state = { nodes: new Map(), professions: [], attempt: null, selectedNodeId: null, lastResult: null, noticeTimer: null, serverOffset: 0, inventory: {}, completing: false, refreshing: null, viewportPositioned: false, pan: null };
    const el = { field: document.getElementById('gathering-field'), nodes: document.getElementById('gathering-nodes'), empty: document.getElementById('gathering-empty'), selection: document.getElementById('gathering-selection'), professions: document.getElementById('gathering-professions'), bag: document.getElementById('gathering-bag'), tooltip: document.getElementById('gathering-tooltip'), notice: document.getElementById('gathering-notice'), modal: document.getElementById('gathering-modal'), modalOverlay: document.getElementById('gathering-modal-overlay'), modalProgress: document.getElementById('gathering-modal-progress'), modalFill: document.getElementById('gathering-modal-fill'), modalPercent: document.getElementById('gathering-modal-percent'), modalError: document.getElementById('gathering-modal-error'), modalCancel: document.getElementById('gathering-modal-cancel'), modalClose: document.getElementById('gathering-modal-close') };

    async function request(url, method = 'GET') {
        const response = await GameActionRequest.request(url, {
            method,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await response.json();
        if (!response.ok) throw data;

        return data;
    }
    function showNotice(message, type) { clearTimeout(state.noticeTimer); el.notice.textContent = message; el.notice.className = 'gathering-notice ' + (type || ''); el.notice.style.display = 'block'; state.noticeTimer = window.setTimeout(function () { el.notice.style.display = 'none'; }, 4200); }
    function setLog(message, type) { if (type) showNotice(message, type); }
    function escapeHtml(value) { const div = document.createElement('div'); div.textContent = value == null ? '' : String(value); return div.innerHTML; }
    function openProgressModal(node) {
        const nodeId = node?.id || state.attempt?.nodeId || null;
        const sameAttempt = el.modal.style.display === 'block' && String(el.modal.dataset.nodeId || '') === String(nodeId || '');
        el.modal.dataset.nodeId = nodeId || '';
        if (!sameAttempt) { clearProgressModalError(); setProgressModalBusy(false); updateProgressModal(0); }
        el.modalOverlay.style.display = 'block'; el.modal.style.display = 'block';
    }
    function updateProgressModal(percent) { const normalized = Math.max(0, Math.min(100, Number(percent) || 0)); el.modalFill.style.width = normalized.toFixed(2) + '%'; el.modalPercent.textContent = Math.round(normalized) + '%'; el.modalProgress.setAttribute('aria-valuenow', String(Math.round(normalized))); }
    function setProgressModalBusy(busy) { el.modalCancel.disabled = !!busy; }
    function clearProgressModalError() { el.modalError.textContent = ''; el.modalError.style.display = 'none'; el.modalCancel.value = gameTranslate("Отменить"); }
    function showProgressModalError(message) { el.modalError.textContent = message || gameTranslate('Не удалось выполнить добычу.'); el.modalError.style.display = 'block'; el.modalCancel.value = state.attempt ? gameTranslate("Отменить") : gameTranslate("Закрыть"); setProgressModalBusy(false); el.modalOverlay.style.display = 'block'; el.modal.style.display = 'block'; }
    function closeProgressModal() { el.modal.dataset.nodeId = ''; el.modalOverlay.style.display = 'none'; el.modal.style.display = 'none'; clearProgressModalError(); updateProgressModal(0); setProgressModalBusy(false); }
    function handleProgressModalAction() { if (state.attempt) { cancelGathering(); return; } closeProgressModal(); }
    function positionViewportOnce() { if (state.viewportPositioned) return; state.viewportPositioned = true; window.requestAnimationFrame(function () { el.field.scrollLeft = Math.max(0, (el.field.scrollWidth - el.field.clientWidth) / 2); el.field.scrollTop = Math.max(0, (el.field.scrollHeight - el.field.clientHeight) / 2); }); }
    function startPan(event) { if (event.button !== 0 || event.target.closest('.gathering-node')) return; state.pan = { pointerId: event.pointerId, x: event.clientX, y: event.clientY, left: el.field.scrollLeft, top: el.field.scrollTop }; el.field.classList.add('is-dragging'); el.field.setPointerCapture(event.pointerId); }
    function movePan(event) { if (!state.pan || state.pan.pointerId !== event.pointerId) return; el.field.scrollLeft = state.pan.left - (event.clientX - state.pan.x); el.field.scrollTop = state.pan.top - (event.clientY - state.pan.y); }
    function stopPan(event) { if (!state.pan || state.pan.pointerId !== event.pointerId) return; state.pan = null; el.field.classList.remove('is-dragging'); if (el.field.hasPointerCapture(event.pointerId)) el.field.releasePointerCapture(event.pointerId); }
    function applyState(data) {
        state.serverOffset = Date.parse(data.serverTime) - Date.now(); state.professions = data.professions || []; state.attempt = data.activeAttempt || null;
        state.nodes = new Map((data.nodes || []).map(function (node) { return [Number(node.id), node]; }));
        if (state.attempt) state.selectedNodeId = Number(state.attempt.nodeId); else if (state.selectedNodeId !== null && !state.nodes.has(state.selectedNodeId)) state.selectedNodeId = null;
        el.empty.hidden = data.enabled && state.nodes.size > 0; if (!el.empty.hidden) el.empty.textContent = data.message || gameTranslate("На карте нет доступных ресурсов.");
        renderProfessions(); renderNodes(); renderSelection(); renderProgress();
    }
    function renderProfessions() {
        if (!state.professions.length) { el.professions.innerHTML = '<div class="gathering-note">' + gameTranslate("Профессии ещё не созданы. Выполните миграции.") + '</div>'; return; }
        el.professions.innerHTML = state.professions.map(function (p) { const progress = Math.min(100, p.levelExperience / p.levelExperienceRequired * 100); return '<div class="gathering-skill"><div class="gathering-skill-row"><span>' + escapeHtml(p.name) + ' <span class="gathering-skill-level">' + p.level + ' ' + gameTranslate("ур.") + '</span></span><span>' + Math.round(progress) + '%</span></div><div class="gathering-xp-track"><div class="gathering-xp-fill" style="width:' + progress + '%"></div></div></div>'; }).join('') + '<div class="gathering-note">' + gameTranslate("Опыт начисляется только за успешно добытый ресурс.") + '</div>';
    }
    function renderNodes() {
        const existing = new Map(Array.from(el.nodes.querySelectorAll('.gathering-node')).map(function (node) { return [Number(node.dataset.nodeId), node]; }));
        existing.forEach(function (node, id) { if (!state.nodes.has(id)) node.remove(); });
        state.nodes.forEach(function (node) {
            let button = existing.get(node.id);
            if (!button) {
                button = document.createElement('button'); button.type = 'button'; button.className = 'gathering-node'; button.dataset.nodeId = node.id;
                button.innerHTML = '<span class="gathering-node-ring"><img class="gathering-node-icon" alt=""></span><span class="gathering-node-gatherers" aria-hidden="true"></span>';
                button.addEventListener('click', function () { selectNode(Number(button.dataset.nodeId)); });
                button.addEventListener('dblclick', function (event) { event.preventDefault(); startGathering(Number(button.dataset.nodeId)); });
                button.addEventListener('keydown', function (event) { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); startGathering(Number(button.dataset.nodeId)); } });
                button.addEventListener('pointerenter', showTooltip); button.addEventListener('pointermove', positionTooltip); button.addEventListener('pointerleave', function () { el.tooltip.style.display = 'none'; }); el.nodes.appendChild(button);
            }
            button.style.left = node.x + '%'; button.style.top = node.y + '%'; button.style.setProperty('--rarity', node.rarityColor);
            button.querySelector('.gathering-node-icon').src = node.image; button.querySelector('.gathering-node-icon').alt = node.name;
            const active = !!state.attempt && state.attempt.nodeId === node.id; button.classList.toggle('is-active', active); button.classList.toggle('is-selected', state.selectedNodeId === node.id); button.classList.toggle('is-busy', node.busy);
            button.querySelector('.gathering-node-gatherers').textContent = node.gatheringPlayersCount > 0 ? node.gatheringPlayersCount : '';
            button.setAttribute('aria-label', node.name + (node.gatheringPlayersCount > 0 ? gameTranslate(": сейчас добывают: ") + node.gatheringPlayersCount + '.' : (node.blockedReason ? ': ' + node.blockedReason : '')));
        });
    }
    function selectNode(nodeId) { if (!state.nodes.has(nodeId)) return; state.lastResult = null; state.selectedNodeId = nodeId; renderNodes(); renderSelection(); }
    function renderSelection() {
        const node = state.nodes.get(state.selectedNodeId);
        if (!node) { el.selection.className = 'gathering-selection empty'; el.selection.textContent = state.lastResult || gameTranslate("Нажмите на ресурс на карте."); return; }
        el.selection.className = 'gathering-selection';
        el.selection.innerHTML = '<img src="' + escapeHtml(node.image) + '" alt=""><div><div class="gathering-selection-name">' + escapeHtml(node.name) + '</div><div class="gathering-selection-meta">' + gameTranslate("Требуется умение:") + ' ' + escapeHtml(node.professionName || gameTranslate("Ресурс")) + ' ' + node.requiredLevel + ' ' + gameTranslate("ур.") + '</div></div>';
    }
    function showTooltip(event) {
        const node = state.nodes.get(Number(event.currentTarget.dataset.nodeId)); if (!node) return;
        el.tooltip.innerHTML = '<div class="gathering-tooltip-inner"><div class="gathering-tooltip-head"><img class="gathering-tooltip-icon" src="' + escapeHtml(node.image) + '" alt=""><div><div class="gathering-tooltip-name">' + escapeHtml(node.name) + '</div><div class="gathering-tooltip-rarity" style="color:' + escapeHtml(node.rarityColor) + '">' + escapeHtml(node.rarityLabel) + '</div></div></div><div class="gathering-tooltip-row"><span>' + gameTranslate("Требуется умение") + '</span><span>' + escapeHtml(node.professionName) + ' ' + node.requiredLevel + ' ' + gameTranslate("ур.") + '</span></div><div class="gathering-tooltip-row"><span>' + gameTranslate("Инструмент") + '</span><span>' + escapeHtml(node.toolName) + '</span></div>' + (node.blockedReason ? '<div class="gathering-tooltip-warning">' + escapeHtml(node.blockedReason) + '</div>' : '') + '</div>';
        el.tooltip.style.display = 'block'; positionTooltip(event);
    }
    function positionTooltip(event) { const bounds = el.tooltip.getBoundingClientRect(); let left = event.clientX + 12, top = event.clientY + 12; if (left + bounds.width > innerWidth - 8) left = event.clientX - bounds.width - 12; if (top + bounds.height > innerHeight - 8) top = event.clientY - bounds.height - 12; el.tooltip.style.left = left + 'px'; el.tooltip.style.top = top + 'px'; }
    function startGathering(nodeId) {
        const node = state.nodes.get(nodeId); if (!node || state.attempt) { setLog(gameTranslate("Сначала завершите текущую добычу."), 'is-warn'); return; }
        state.lastResult = null; state.selectedNodeId = nodeId; openProgressModal(node); clearProgressModalError(); setProgressModalBusy(true); request(urls.start.replace('__NODE__', String(nodeId)), 'POST').then(function (data) { state.attempt = data.attempt; setProgressModalBusy(false); setLog(data.message); renderNodes(); renderSelection(); renderProgress(); }).catch(function (error) { const message = error.message || gameTranslate("Не удалось начать добычу."); state.lastResult = message; showProgressModalError(message); setLog(message, 'is-error'); refreshState(); });
    }
    function renderProgress() { if (!state.attempt) { if (el.modalError.style.display !== 'block') closeProgressModal(); else el.modalCancel.value = gameTranslate("Закрыть"); return; } const node = state.nodes.get(Number(state.attempt.nodeId)); openProgressModal(node); el.modalCancel.value = gameTranslate("Отменить"); window.requestAnimationFrame(updateProgress); }
    function updateProgress() {
        if (!state.attempt) return; const now = Date.now() + state.serverOffset, start = Date.parse(state.attempt.startedAt), end = Date.parse(state.attempt.completesAt); const progress = Math.max(0, Math.min(1, (now - start) / Math.max(1, end - start))), percent = Math.round(progress * 100);
        updateProgressModal(progress * 100); if (progress < 1) { window.requestAnimationFrame(updateProgress); return; } if (!state.completing) completeGathering();
    }
    function completeGathering() {
        state.completing = true;
        request(urls.complete, 'POST').then(function (data) {
            state.attempt = null;
            state.completing = false;
            state.lastResult = data.ok ? null : data.message;
            if (!data.ok) {
                showProgressModalError(data.message); renderSelection(); setLog(data.message, 'is-error');
                return refreshState();
            }
            closeProgressModal();
            try { window.top.GameAudio?.event('gathering'); } catch (error) {}
            if (data.reward) addRewardToInventory(data.reward);
            (data.bonusRewards || []).forEach(addRewardToInventory);
            setLog(data.message); renderSelection(); renderBag();
            return refreshState();
        }).catch(function (error) {
            state.completing = false;
            state.lastResult = error.message || gameTranslate("Не удалось завершить добычу.");
            showProgressModalError(state.lastResult); renderSelection(); setLog(state.lastResult, 'is-error'); refreshState();
        });
    }
    function cancelGathering() {
        if (!state.attempt || state.completing) return;
        state.completing = true; setProgressModalBusy(true); request(urls.cancel, 'POST').then(function (data) { state.attempt = null; state.completing = false; setProgressModalBusy(false); setLog(data.message); renderNodes(); renderProgress(); return refreshState(); }).catch(function (error) { const message = error.message || gameTranslate("Не удалось отменить добычу."); state.completing = false; showProgressModalError(message); setLog(message, 'is-error'); });
    }
    function addRewardToInventory(item) { state.inventory[item.shareItemId] = { ...item, count: (state.inventory[item.shareItemId]?.count || 0) + item.count }; }
    function renderBag() { const items = Object.values(state.inventory); el.bag.innerHTML = items.length ? items.map(function (item) { return '<li><img src="' + escapeHtml(item.image) + '" alt=""><span>' + escapeHtml(item.name) + '</span><span class="gathering-bag-count">×' + item.count + '</span></li>'; }).join('') : '<li class="empty">' + gameTranslate("пока ничего") + '</li>'; }
    function refreshState() {
        if (state.refreshing) return state.refreshing;
        state.refreshing = request(urls.state).then(applyState).catch(function (error) { const message = error.message || gameTranslate("Не удалось обновить общее поле карты."); if (el.modal.style.display === 'block') showProgressModalError(message); setLog(message, 'is-error'); }).finally(function () { state.refreshing = null; });
        return state.refreshing;
    }
    function subscribeToGatheringMap() {
        if (!window.Echo || mapId < 1) { setLog(gameTranslate("Не удалось подключиться к обновлениям карты."), 'is-error'); return; }
        window.Echo.channel('gathering.map.' + mapId).listen('.gathering.map.updated', refreshState);
        const connection = window.Echo.connector && window.Echo.connector.pusher ? window.Echo.connector.pusher.connection : null;
        if (connection) {
            connection.bind('connected', refreshState);
            connection.bind('unavailable', function () { setLog(gameTranslate("Связь с картой потеряна. Выполняется переподключение."), 'is-warn'); });
        }
    }
    el.field.addEventListener('pointerdown', startPan); el.field.addEventListener('pointermove', movePan); el.field.addEventListener('pointerup', stopPan); el.field.addEventListener('pointercancel', stopPan);
    el.modalCancel.addEventListener('click', handleProgressModalAction); el.modalClose.addEventListener('click', handleProgressModalAction); el.modalClose.addEventListener('keydown', function (event) { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); handleProgressModalAction(); } });
    window.addEventListener('pagehide', function () { try { window.parent.setMapHiddenForGathering(false); } catch (e) {} closeProgressModal(); if (window.Echo) window.Echo.leave('gathering.map.' + mapId); if (!state.attempt) return; const form = new FormData(); form.append('_token', csrf); navigator.sendBeacon(urls.cancel, form); });
    applyState(initial); positionViewportOnce(); setLog(initial.message || gameTranslate("Ресурсы доступны. Перемещайте карту и дважды нажмите на кружок, чтобы начать добычу."));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', subscribeToGatheringMap, { once: true }); else subscribeToGatheringMap();
})();
</script>
</body>
</html>
