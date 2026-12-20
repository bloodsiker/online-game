<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.favicons')
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" id="game-viewport" content="width=device-width, initial-scale=1.0">
    <script>
        // Телефон/планшет: показываем игру как на десктопе (ширина 1280px): страница сама вписывается в экран,
        // дальше игрок увеличивает нужное место пальцами. Элементы под узкий экран не перестраиваются.
        (function () {
            var shortSide = Math.min(screen.width, screen.height);
            if (shortSide < 900) {
                document.getElementById('game-viewport').setAttribute('content', 'width=1280, user-scalable=yes, maximum-scale=5');
            }
        })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('ui.game') }}</title>
    <script>window.gameSettings = @js($gameSettings ?? \App\Modules\User\Domain\Settings\GameSettingsDefinition::defaults());</script>
    <script src="{{ asset('js/notification-sounds.js') }}?v={{ filemtime(public_path('js/notification-sounds.js')) }}" data-sound-base="{{ asset('audio/notifications') }}/" defer></script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}" defer></script>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}?v={{ filemtime(public_path('css/main.css')) }}">
    @vite('resources/js/app.js')
    @if ($gameSettings['character_tutorial_pending'] ?? false)
        @vite('resources/js/character-tutorial/app.js')
    @endif
    <style>
        html {
            height: 100%;
        }
        body {
            height: 100vh;
            margin: 0;
            background-color: #ffe4aa;
            overflow-y: hidden;
            font-family: Tahoma;
            font-size: 14px;
        }

        .game-layout {
            display: grid;
            grid-template-rows: 90px minmax(0, 1fr) 12px minmax(105px, 30%);
            height: 100%;
        }
        .game-layout > .tbl-main_top-bg {
            display: grid;
            align-items: center;
            height: auto;
        }
        .game-panels {
            display: flex;
            min-height: 0;
        }
        .game-panel {
            flex: 0 0 auto;
        }
        #game-panel {
            flex: 1 1 0;
            min-width: 0;
        }
        .game-panel-frame {
            position: relative;
        }
        .game-panel-frame > iframe {
            position: absolute;
            inset: 0;
        }
        .game-layout iframe {
            display: block;
        }

        .pts-form__free { text-align: center; margin-bottom: 8px; font-size: 11px; color: #2a1a0e; }
        .pts-form__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 6px 2px; border-bottom: 1px solid #e8d4c0; }
        .pts-form__row label { width: 82px; flex-shrink: 0; font-weight: bold; color: #2a1a0e; }
        .pts-form__base { width: 56px; flex-shrink: 0; font-size: 12px; }
        .pts-form__base b, .pts-form__free b { color: #8b2000; }
        .pts-form__bonus { color: #2a7a2a; font-size: 11px; }
        .pts-form__bonus.is-negative { color: #8b2020; }
        .pts-form__field { display: flex; align-items: center; gap: 5px; }
        .pts-form__field button {
            width: 24px; height: 24px; border: 1px solid #a07040; border-radius: 3px;
            background: url(/img/bg/table-header.jpg) repeat-x top left #c8924a; color: #461c0b;
            font-weight: bold; font-size: 15px; cursor: pointer; padding: 0; line-height: 1;
            text-shadow: 0 1px 0 rgba(255, 255, 255, .4); box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25);
        }
        .pts-form__field button:disabled { opacity: .55; cursor: default; }
        .pts-form__field input {
            width: 34px; text-align: center; border: 1px solid #cebbaa; border-radius: 3px; padding: 3px 0;
            font: bold 12px Tahoma, sans-serif; color: #461c0b; background: #fffaf3;
        }
        .pts-form__total { margin-left: 4px; font-size: 12px; color: #555; }
        .pts-form__total b { color: #2a1a0e; }
        .pts-form__error { margin-top: 8px; padding: 5px 8px; background: #feefb6; border: 1px solid #e0d080; border-radius: 4px; font-size: 11px; color: #5a4a00; }
        .pts-form__actions { display: flex; gap: 8px; margin: 12px 0 6px; justify-content: center; }

        #pts-modal > .popup_global_container {
            width: 400px;
        }

        #pts-modal[data-mode="points"] > .popup_global_container {
            width: min(440px, calc(100dvw - 24px));
        }

        .tbl-main_top-bg {
            background-image: url({{ asset('img/bg/tbl-main_top-bg.gif') }});
            background-repeat: repeat-x;
            height: 73px;
        }
        .bg {
            background-color: #000;
            background-image: url({{ asset('img/bg/bg.gif') }});
            background-attachment: fixed;
            background-position: 0 5px;
        }
        .tbl-sts_top {
            background-image: url({{ asset('img/bg/tbl-sts_top.gif') }});
            background-repeat: repeat-x;
            background-position: bottom;
            height: 19px;
        }
        .tbl-sts-bb {
            background: url({{ asset('img/bg/tbl-sts.png') }}) left top repeat-x;
        }
        .tbl-sts b {
            background: url({{ asset('img/bg/tbl-sts.png') }}) no-repeat;
            display: block;
            height: 19px;
            overflow: hidden;
            width: 19px;
        }
        .tbl-sts-lt b {
            background-position: 0 -50px;
        }
        .tbl-sts-rt b {
            background-position: 0 -100px;
        }
        .tbl-sts-lb b {
            background-position: 0 -170px;
        }
        .tbl-sts-rb b {
            background-position: 0 -219px;
        }
        .tbl-sts-ltb b {
            background-position: 0 -69px;
            height: 20px;
        }
        .tbl-sts-lbt b {
            background-position: 0 -150px;
            height: 20px;
        }
        .tbl-sts-rtb b {
            background-position: 0 -119px;
            height: 20px;
        }
        .tbl-sts-rbt b {
            background-position: 0 -200px;
            height: 20px;
        }
        .tbl-sts_left {
            background-image: url({{ asset('img/bg/tbl-sts_left.gif') }});
            background-repeat: repeat-y;
            width: 19px;
            background-position: right;
        }
        .tbl-sts_right {
            background-image: url({{ asset('img/bg/tbl-sts_right.gif') }});
            background-repeat: repeat-y;
            width: 19px;
        }
        .bgg {
            background-image: url({{ asset('img/bg/bgg.gif') }});
        }


        /** red line **/
        .tbl-main_left-bottom-bg {
            background: url({{ asset('img/bg/tbl-main_left-bottom-bg.gif') }}) no-repeat bottom;
            height: 9px;
        }
        .tbl-main_center-bottom {
            background: url({{ asset('img/bg/tbl-main_center-bottom.gif') }}) repeat-x bottom;
            height: 9px;
        }
        .tbl-main_right-bottom-bg {
            background: url({{ asset('img/bg/tbl-main_right-bottom-bg.gif') }}) no-repeat bottom;
            height: 9px;
        }

        .td-map {
            padding: 0 !important;
            overflow: hidden;
        }

        .map-wrapper {
            width: 340px;
            overflow: hidden;
            transition: width 0.3s ease, opacity 0.3s ease;
            opacity: 1;
            height: 100%;
        }

        .map-wrapper.hidden {
            width: 0;
            opacity: 0;
        }
        @if(!($gameSettings['show_item_tooltips'] ?? true))
        #hotbar .slot[data-entity-type="item"] .tooltip { display: none; }
        @endif
        .hotbar-picker-dialog { padding: 0; border: 0; background: transparent; overflow: visible; max-width: 96vw; }
        .hotbar-picker-dialog::backdrop { background: rgba(0, 0, 0, .45); overflow: hidden; overscroll-behavior: contain; }
        .hotbar-picker-dialog iframe { display: block; width: min(880px, 96vw); height: min(600px, 90vh); border: 0; background: transparent; }

        .map-toggle-btn {
            position: absolute;
            top: 50%;
            left: -3px;
            transform: translateY(-50%);
            width: 14px;
            height: 70px;
            background: linear-gradient(to bottom, #e0b870, #b07030, #e0b870);
            border: 1px solid #7a4010;
            border-right: none;
            border-radius: 8px 0 0 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            box-shadow: -2px 0 6px rgba(0,0,0,0.35);
            transition: background 0.15s, left 0.3s ease;
            z-index: 10;
        }
        .map-toggle-btn:hover {
            background: linear-gradient(to bottom, #f0cc88, #c88040, #f0cc88);
        }
        .map-toggle-btn:active {
            background: linear-gradient(to bottom, #a06020, #d4a060, #a06020);
        }
        .map-toggle-arrow {
            display: inline-block;
            width: 0;
            height: 0;
            border-top: 5px solid transparent;
            border-bottom: 5px solid transparent;
            border-right: 6px solid #4a1a00;
            transition: transform 0.3s ease;
        }
        .map-toggle-arrow.open {
            transform: rotate(180deg);
        }
        .td-map--left .map-toggle-btn {
            left: auto;
            right: -3px;
            border-right: 1px solid #7a4010;
            border-left: none;
            border-radius: 0 8px 8px 0;
            box-shadow: 2px 0 6px rgba(0,0,0,0.35);
            transition: background 0.15s, right 0.3s ease;
        }
        .td-map--left .map-toggle-arrow {
            border-right: none;
            border-left: 6px solid #4a1a00;
        }
    </style>
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body class="bg">

<div class="tbl-main_top-right-bg" style="position: absolute;width: 60px;height: 90px;top: 0;left: 0;">
    <img src="{{ asset('img/bg/main_corner_left.png') }}" width="65" height="66" border="0">
</div>
<div class="tbl-main_top-right-bg" style="position: absolute;width: 60px;height: 90px;top: 0;right: 5px;">
    <img src="{{ asset('img/bg/main_corner_right.png') }}" width="65" height="66" border="0">
</div>

<div class="game-layout">
    <div class="tbl-main_top-bg">
        <iframe id="menu-frame" width="100%" height="78" frameborder="0" src="{{ route('menu') }}"></iframe>
    </div>
    <div class="game-panels">
        <div class="game-panel">
            <table width="258" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                <tr height="33">
                    <td width="19" valign="bottom" align="right" class="tbl-sts tbl-sts-lt"><b></b></td>
                    <td class="tbl-sts_top" align="left" valign="top"></td>
                    <td width="19" valign="bottom" class="tbl-sts tbl-sts-rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-sts_left" valign="top">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" align="right" class="tbl-sts tbl-sts-ltb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" align="right" class="tbl-sts tbl-sts-lbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                    <td id="hero_content" class="bgg game-panel-frame" align="left" valign="top" width="100%">

                        <iframe width="100%" name="hero" height="100%" frameborder="0" id="character-frame" src="{{ route('hero') }}"></iframe>

                    </td>
                    <td valign="top" class="tbl-sts_right">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" class="tbl-sts tbl-sts-rtb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" class="tbl-sts tbl-sts-rbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr height="19">
                    <td align="right" class="tbl-sts tbl-sts-lb"><b></b></td>
                    <td class="tbl-sts tbl-sts-bb">&nbsp;</td>
                    <td class="tbl-sts tbl-sts-rb"><b></b></td>
                </tr>
                </tbody>
            </table>
        </div>
        @if(($gameSettings['show_map'] ?? true) && ($gameSettings['map_side'] ?? 'right') === 'left')
            @include('interface::partials.sidebar-map')
        @endif
        <div class="game-panel" id="game-panel">
            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                <tr height="33">
                    <td width="19" valign="bottom" align="right" class="tbl-sts tbl-sts-lt"><b></b></td>
                    <td class="tbl-sts_top" align="left" valign="top"></td>
                    <td width="19" valign="bottom" class="tbl-sts tbl-sts-rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-sts_left" valign="top">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" align="right" class="tbl-sts tbl-sts-ltb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" align="right" class="tbl-sts tbl-sts-lbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>

                    <td id="body_content" class="bgg game-panel-frame" align="left" valign="top" width="100%">

                        <iframe width="100%" name="game" height="100%" frameborder="0" id="game-frame" src="{{ route('location') }}"></iframe>

                        <div class="drag-overlay" id="drag-overlay"></div>
                        {{-- Optional hotbar --}}
                        @if($gameSettings['show_hotbar'] ?? true)
                        <div class="hotbar-container" id="hotbar">
                            <div class="hotbar-drag-handle">⋮⋮</div>

                            <span class="hotbar-collapsed-label"></span>

                            <div class="hotbar" id="hotbar-slots">
                                {{-- Слоты рендерятся динамически через JS после загрузки /hotbar --}}
                            </div>

                            <div class="hotbar-toggle" id="hotbar-toggle">
                                <span class="toggle-icon">◀</span>
                            </div>
                        </div>

                        <dialog id="hotbar-picker" class="hotbar-picker-dialog" closedby="any" aria-label="{{ __('Добавление') }}">
                            <iframe id="hotbar-picker-frame" title="{{ __('Добавление') }}"></iframe>
                        </dialog>

                        <script>
                            const hotbar = document.getElementById('hotbar');
                            const hotbarSlots = document.getElementById('hotbar-slots');
                            const dragHandle = document.querySelector('.hotbar-drag-handle');
                            const bodyContent = document.getElementById('body_content');
                            const gameFrame = document.getElementById('game-frame');
                            const dragOverlay = document.getElementById('drag-overlay');
                            const toggleButton = document.getElementById('hotbar-toggle');
                            const toggleIcon = toggleButton.querySelector('.toggle-icon');

                            // Данные слотов, загруженные с сервера
                            let hotbarData = {};

                            // Подпись клавиши слота: назначенная игроком в настройках (по умолчанию 1–9 и 0).
                            function hotbarKeyLabel(slotNumber) {
                                if (slotNumber < 1 || slotNumber > 10) return '';
                                const code = ((window.gameSettings || {}).hotkeys || {})['hotbar_' + slotNumber]
                                    || (slotNumber === 10 ? 'Digit0' : 'Digit' + slotNumber);
                                const names = { ArrowUp: '↑', ArrowDown: '↓', ArrowLeft: '←', ArrowRight: '→', Space: '␣' };
                                if (names[code]) return names[code];
                                if (/^Key[A-Z]$/.test(code)) return code.slice(3);
                                if (/^Digit[0-9]$/.test(code)) return code.slice(5);
                                if (/^Numpad/.test(code)) return 'N' + code.slice(6);
                                return code;
                            }

                            function buildSlotHtml(slot) {
                                const empty = slot.empty;
                                const cls = empty ? 'slot empty' : 'slot';
                                const icon = slot.image
                                    ? `<img src="${slot.image}" class="slot-img" alt="" style="width:40px;height:40px;object-fit:cover;display:block;border-radius:5px;">`
                                    : `<span class="icon"></span>`;
                                const name = slot.name ?? gameTranslate('Пустой слот');
                                const cooldown = slot.cooldown ?? 0;
                                const cooldownUntil = slot.cooldown_until ?? '';
                                const countLine = (!empty && slot.entity_type === 'item' && slot.count != null)
                                    ? `<div class="tooltip-count">${gameTranslate('Количество:')} <span class="count-val">${slot.count}</span></div>`
                                    : '';
                                return `
                                    <div class="${cls}" data-slot="${slot.slot}" data-cooldown="${cooldown}" data-cooldown-until="${cooldownUntil}" data-entity-type="${slot.entity_type ?? ''}" data-entity-id="${slot.entity_id ?? ''}">
                                        ${icon}
                                        <span class="keybind">${hotbarKeyLabel(slot.slot)}</span>
                                        <div class="cooldown"></div>
                                        ${empty ? '' : `<button type="button" class="slot-clear" data-slot="${slot.slot}" title="${gameTranslate('Убрать из панели')}" aria-label="${gameTranslate('Убрать из панели')}"></button>`}
                                        <div class="tooltip">
                                            <div class="name">${name}</div>
                                            ${countLine}
                                        </div>
                                    </div>`;
                            }

                            function renderHotbar(data) {
                                syncHotbarClock(data.server_time_ms);
                                Object.values(hotbarCooldownTimers).forEach(clearTimeout);
                                hotbarCooldownTimers = {};
                                hotbarData = {};
                                hotbarSlots.innerHTML = data.slots.map(buildSlotHtml).join('');
                                data.slots.forEach(s => {
                                    if (!s.empty) hotbarData[s.slot] = s;
                                });
                                bindSlotEvents();

                                hotbarSlots.querySelectorAll('.slot[data-cooldown-until]').forEach(slot => {
                                    const until = Number(slot.dataset.cooldownUntil || 0);
                                    if (until * 1000 > hotbarServerNow()) {
                                        startHotbarCooldown(slot, until);
                                    }
                                });
                            }

                            function bindSlotEvents() {
                                hotbarSlots.querySelectorAll('.slot-clear').forEach(btn => {
                                    btn.addEventListener('click', (event) => {
                                        event.stopPropagation();
                                        clearHotbarSlot(parseInt(btn.dataset.slot));
                                    });
                                });
                                hotbarSlots.querySelectorAll('.slot').forEach(slot => {
                                    slot.addEventListener('click', () => {
                                        const slotNumber = parseInt(slot.getAttribute('data-slot'));
                                        if (slot.classList.contains('empty')) {
                                            openHotbarPicker(slotNumber);
                                            return;
                                        }
                                        useAbility(slotNumber);
                                    });
                                });
                            }

                            function clearHotbarSlot(slotNumber) {
                                fetch(@json(url('/hotbar/clear')) + '/' + slotNumber, {
                                    method: 'DELETE',
                                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': hotbarCsrf },
                                })
                                    .then(r => r.json())
                                    .then(data => {
                                        if (data.status === 'success') refreshHotbar();
                                        else showHotbarMessage(data.message);
                                    })
                                    .catch(() => showHotbarMessage(gameTranslate('Не удалось убрать предмет.')));
                            }

                            const hotbarPicker = document.getElementById('hotbar-picker');
                            const hotbarPickerFrame = document.getElementById('hotbar-picker-frame');

                            function openHotbarPicker(slotNumber) {
                                hotbarPickerFrame.src = @json(route('slots')) + '?group=slots&pick=' + slotNumber;
                                hotbarPicker.showModal();
                                // Модалка лежит в top layer — выше любого z-index, поэтому тултип предметов
                                // переносим внутрь неё, иначе он остаётся под окном.
                                const tip = document.getElementById('artifact_alt');
                                if (tip) hotbarPicker.appendChild(tip);
                            }

                            function closeHotbarPicker() {
                                if (hotbarPicker.open) hotbarPicker.close();
                            }

                            hotbarPicker.addEventListener('close', () => {
                                hotbarPickerFrame.removeAttribute('src');
                                const tip = document.getElementById('artifact_alt');
                                if (tip) {
                                    tip.style.display = 'none';
                                    document.body.appendChild(tip);
                                }
                            });

                            const hotbarCsrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                            let hotbarCooldownTimers = {};
                            let hotbarClockOffset = Date.now() - performance.now();

                            function syncHotbarClock(serverTimeMs) {
                                if (Number.isFinite(serverTimeMs)) {
                                    hotbarClockOffset = serverTimeMs - performance.now();
                                }
                            }

                            function hotbarServerNow() {
                                return performance.now() + hotbarClockOffset;
                            }

                            function startHotbarCooldown(slot, untilTimestamp) {
                                const slotNumber = slot.dataset.slot;
                                const cooldownEl = slot.querySelector('.cooldown');
                                clearTimeout(hotbarCooldownTimers[slotNumber]);
                                slot.classList.add('on-cooldown');

                                const tick = () => {
                                    const remainingMs = untilTimestamp * 1000 - hotbarServerNow();
                                    if (remainingMs > 0) {
                                        cooldownEl.textContent = Math.ceil(remainingMs / 1000);
                                        hotbarCooldownTimers[slotNumber] = setTimeout(tick, remainingMs % 1000 || 1000);
                                        return;
                                    }

                                    delete hotbarCooldownTimers[slotNumber];
                                    slot.classList.remove('on-cooldown');
                                    cooldownEl.textContent = '';
                                };

                                tick();
                            }

                            function showHotbarMessage(message) {
                                if (message) showErrorIframe(message);
                            }

                            function useAbility(slotNumber) {
                                const slot = hotbarSlots.querySelector(`[data-slot="${slotNumber}"]`);
                                if (!slot || slot.classList.contains('empty')) return;
                                if (slot.classList.contains('on-cooldown')) return;

                                const entityType  = slot.dataset.entityType;
                                const entityId = Number(slot.dataset.entityId || 0);

                                slot.classList.add('active');
                                setTimeout(() => slot.classList.remove('active'), 300);

                                if (entityType === 'item') {
                                    fetch('{{ route('hotbar.use') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': hotbarCsrf,
                                        },
                                        body: JSON.stringify({ slot: slotNumber }),
                                    })
                                    .then(r => r.json())
                                    .then(data => {
                                        syncHotbarClock(data.server_time_ms);
                                        if (data.action === 'fill_quiver') {
                                            if (data.status === 'success' || data.slot_cleared) {
                                                refreshHotbar();
                                                gameFrame.contentWindow?.postMessage({
                                                    backpack_update: {
                                                        item_id: entityId,
                                                        count: data.count,
                                                        removed: !!data.slot_cleared,
                                                    },
                                                    equipment_changed: data.status === 'success',
                                                    quiver_arrow_count: data.quiver_arrow_count,
                                                }, window.location.origin);
                                            }
                                            showHotbarMessage(data.message);
                                            return;
                                        }
                                        if (data.action === 'treasure_check') {
                                            showHotbarMessage(data.message);
                                            if (data.status === 'success') {
                                                refreshHotbar();
                                                gameFrame.src = @json(route('location'));
                                            }
                                            return;
                                        }
                                        const itemCooldownUntil = Number(data.cooldown_until || 0);
                                        if (itemCooldownUntil * 1000 > hotbarServerNow() && !data.slot_cleared) {
                                            startHotbarCooldown(slot, itemCooldownUntil);
                                            refreshHotbar();
                                        }
                                        if (data.slot_cleared) {
                                            refreshHotbar();
                                        } else if (data.status === 'success') {
                                            const countEl = slot.querySelector('.count-val');
                                            if (countEl) countEl.textContent = data.count;
                                        }
                                        if (data.status === 'success') {
                                            const hpMp = {
                                                hp: { current: data.hp_now, max: data.hp_max },
                                                mp: { current: data.mp_now, max: data.mp_max },
                                                backpack_update: {
                                                    item_id: parseInt(slot.dataset.entityId),
                                                    count:   data.count,
                                                    removed: !!data.slot_cleared,
                                                },
                                            };
                                            sendToFrame('character-frame', hpMp);
                                            gameFrame.contentWindow?.postMessage(hpMp, '*');
                                        } else {
                                            showHotbarMessage(data.message);
                                        }
                                    })
                                    .catch(() => showHotbarMessage(gameTranslate('Не удалось использовать предмет.')));
                                }

                                if (entityType === 'skill') {
                                    let battleTarget = null;
                                    try {
                                        battleTarget = gameFrame.contentWindow?.battleTarget ?? null;
                                    } catch (e) {}

                                    if (battleTarget) {
                                        queueAttack(entityId);
                                        return;
                                    }

                                    fetch(`{{ url('/magic-skill') }}/${entityId}/use`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': hotbarCsrf,
                                            'Accept': 'application/json',
                                        },
                                        body: JSON.stringify({ target_player_id: null }),
                                    })
                                    .then(async response => {
                                        const data = await response.json();
                                        if (!response.ok || data.status !== 'success') {
                                            throw new Error(data.message || gameTranslate('Не удалось применить заклинание.'));
                                        }

                                        // Лог заклинания приходит HTML-ом (жирный, цвет) — окно чистит теги по белому списку.
                                        if (data.message) showErrorIframe(data.message, { html: true });
                                        if (data.hp && data.mp) {
                                            const state = { hp: data.hp, mp: data.mp };
                                            sendToFrame('character-frame', state);
                                            gameFrame.contentWindow?.postMessage(state, window.location.origin);
                                        }
                                        if (Array.isArray(data.blessings) && data.blessings.length) {
                                            sendToFrame('character-frame', { appliedEffects: data.blessings });
                                        }
                                        if (data.cooldown_until) {
                                            slot.dataset.cooldownUntil = data.cooldown_until;
                                            startHotbarCooldown(slot, Number(data.cooldown_until));
                                        }
                                    })
                                    .catch(error => showHotbarMessage(error.message));
                                }
                            }

                            // Загрузка хотбара с сервера (также доступна дочерним фреймам)
                            function refreshHotbar() {
                                fetch('{{ route('hotbar.index') }}', { cache: 'no-store' })
                                    .then(r => r.json())
                                    .then(renderHotbar);
                            }

                            gameFrame.addEventListener('load', refreshHotbar);

                            refreshHotbar();

                            // Позиция панели задаётся относительно всего окна, а не игрового блока.
                            function hotbarStorage(key, value) {
                                try {
                                    if (value === undefined) return localStorage.getItem(key);
                                    localStorage.setItem(key, value);
                                } catch (error) { /* Панель работает и при недоступном localStorage. */ }
                                return null;
                            }

                            let isCollapsed = hotbarStorage('hotbar-collapsed') === 'true';
                            let hasHotbarPosition = false;
                            let hotbarPositionReady = false;
                            let dragPointer = null;
                            let offsetX = 0;
                            let offsetY = 0;

                            hotbar.classList.toggle('collapsed', isCollapsed);
                            toggleIcon.textContent = isCollapsed ? '▶' : '◀';

                            function positionHotbar(left, top) {
                                const rect = hotbar.getBoundingClientRect();
                                // Оставляем доступными ручку слева и кнопку сворачивания справа.
                                const margin = 18;
                                const maxLeft = Math.max(margin, window.innerWidth - rect.width - margin);
                                const maxTop = Math.max(0, window.innerHeight - rect.height);
                                hotbar.style.left = Math.max(margin, Math.min(left, maxLeft)) + 'px';
                                hotbar.style.top = Math.max(0, Math.min(top, maxTop)) + 'px';
                                hotbar.style.bottom = 'auto';
                                hotbar.style.transform = 'none';
                            }

                            function saveHotbarPosition() {
                                hotbarStorage('hotbar-position', JSON.stringify({
                                    left: hotbar.style.left,
                                    top: hotbar.style.top,
                                    coordinateSpace: 'viewport'
                                }));
                            }

                            function fitHotbar() {
                                if (!hotbarPositionReady || dragPointer !== null) return;
                                if (hasHotbarPosition) {
                                    const rect = hotbar.getBoundingClientRect();
                                    positionHotbar(rect.left, rect.top);
                                } else {
                                    // Начальное положение по-прежнему по центру внизу игрового поля.
                                    const frame = bodyContent.getBoundingClientRect();
                                    const rect = hotbar.getBoundingClientRect();
                                    positionHotbar(frame.left + (frame.width - rect.width) / 2, frame.bottom - rect.height);
                                }
                            }

                            function initializeHotbarPosition() {
                                // Убираем зависимость от обрезки и слоёв таблиц игрового интерфейса.
                                document.body.append(dragOverlay, hotbar);
                                try {
                                    const pos = JSON.parse(hotbarStorage('hotbar-position'));
                                    const left = Number.parseFloat(pos?.left);
                                    const top = Number.parseFloat(pos?.top);
                                    if (Number.isFinite(left) && Number.isFinite(top)) {
                                        const frame = bodyContent.getBoundingClientRect();
                                        const legacy = pos.coordinateSpace !== 'viewport';
                                        positionHotbar(left + (legacy ? frame.left + bodyContent.clientLeft : 0),
                                            top + (legacy ? frame.top + bodyContent.clientTop : 0));
                                        hasHotbarPosition = true;
                                        saveHotbarPosition();
                                    }
                                } catch (error) { /* Повреждённое сохранение не мешает открыть панель. */ }
                                hotbarPositionReady = true;
                                fitHotbar();
                                const observer = new ResizeObserver(fitHotbar);
                                observer.observe(hotbar);
                                observer.observe(bodyContent);
                            }

                            document.addEventListener('DOMContentLoaded', initializeHotbarPosition, { once: true });
                            window.addEventListener('resize', fitHotbar);

                            toggleButton.addEventListener('click', (e) => {
                                e.stopPropagation();
                                const rect = hotbar.getBoundingClientRect();
                                isCollapsed = !isCollapsed;
                                hotbar.classList.toggle('collapsed', isCollapsed);
                                toggleIcon.textContent = isCollapsed ? '▶' : '◀';
                                // Правый край и высота позиции не меняются при сворачивании.
                                hasHotbarPosition = true;
                                positionHotbar(rect.right - hotbar.getBoundingClientRect().width, rect.top);
                                saveHotbarPosition();
                                hotbarStorage('hotbar-collapsed', isCollapsed);
                            });

                            dragHandle.addEventListener('pointerdown', (e) => {
                                if (e.button !== 0 || dragPointer !== null) return;
                                const rect = hotbar.getBoundingClientRect();
                                offsetX = e.clientX - rect.left;
                                offsetY = e.clientY - rect.top;
                                dragPointer = e.pointerId;
                                hasHotbarPosition = true;
                                hotbar.classList.add('dragging');
                                dragOverlay.classList.add('active');
                                dragHandle.setPointerCapture(e.pointerId);
                                e.preventDefault();
                                e.stopPropagation();
                            });

                            document.addEventListener('pointermove', (e) => {
                                if (e.pointerId !== dragPointer) return;
                                positionHotbar(e.clientX - offsetX, e.clientY - offsetY);
                                e.preventDefault();
                            });

                            function stopHotbarDrag(e) {
                                if (dragPointer === null || (e?.pointerId !== undefined && e.pointerId !== dragPointer)) return;
                                const pointerId = dragPointer;
                                dragPointer = null;
                                if (dragHandle.hasPointerCapture(pointerId)) dragHandle.releasePointerCapture(pointerId);
                                hotbar.classList.remove('dragging');
                                dragOverlay.classList.remove('active');
                                saveHotbarPosition();
                            }

                            document.addEventListener('pointerup', stopHotbarDrag);
                            document.addEventListener('pointercancel', stopHotbarDrag);
                            dragHandle.addEventListener('lostpointercapture', stopHotbarDrag);
                            window.addEventListener('blur', () => stopHotbarDrag());
                            document.addEventListener('selectstart', (e) => {
                                if (dragPointer !== null) e.preventDefault();
                            });
                        </script>
                        @else
                            <script>window.refreshHotbar = () => {};</script>
                        @endif
                        {{-- End hotbar --}}
                        <script>
                            let mapVisible = @json($gameSettings['show_map'] ?? true);
                            let mapHiddenForGathering = false;

                            function applyMapState() {
                                const mapWrapper = document.getElementById('map-wrapper');
                                const mapArrow   = document.getElementById('map-toggle-arrow');
                                const mapBtn     = document.querySelector('.map-toggle-btn');
                                if (!mapWrapper || !mapArrow || !mapBtn) return;
                                const mapOnLeft = mapBtn.closest?.('.td-map--left');
                                if (mapVisible && !mapHiddenForGathering) {
                                    mapWrapper.classList.remove('hidden');
                                    mapArrow.classList.add('open');
                                    mapBtn.style[mapOnLeft ? 'right' : 'left'] = '-3px';
                                } else {
                                    mapWrapper.classList.add('hidden');
                                    mapArrow.classList.remove('open');
                                    mapBtn.style[mapOnLeft ? 'right' : 'left'] = mapOnLeft ? '-8px' : '-16px';
                                }
                            }

                            function toggleMap(show) {
                                if (show === undefined) {
                                    mapVisible = !mapVisible;
                                } else {
                                    mapVisible = !!show;
                                }
                                applyMapState();
                            }

                            function setMapHiddenForGathering(hidden) {
                                mapHiddenForGathering = !!hidden;
                                applyMapState();
                            }

                            document.addEventListener('DOMContentLoaded', applyMapState);
                        </script>

                    </td>
                    <td valign="top" class="tbl-sts_right">
                        <table width="19" height="100%" border="0" cellspacing="0" cellpadding="0">
                            <tbody>
                            <tr>
                                <td valign="top" class="tbl-sts tbl-sts-rtb"><b></b></td>
                            </tr>
                            <tr>
                                <td>&nbsp;</td>
                            </tr>
                            <tr>
                                <td valign="bottom" class="tbl-sts tbl-sts-rbt"><b></b></td>
                            </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr height="19">
                    <td align="right" class="tbl-sts tbl-sts-lb"><b></b></td>
                    <td class="tbl-sts tbl-sts-bb">&nbsp;</td>
                    <td class="tbl-sts tbl-sts-rb"><b></b></td>
                </tr>
                </tbody>
            </table>
        </div>
        @if(($gameSettings['show_map'] ?? true) && ($gameSettings['map_side'] ?? 'right') !== 'left')
            @include('interface::partials.sidebar-map')
        @endif
    </div>
    <table border="0" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
        <tr>
            <td width="66" class="tbl-main_left-bottom-bg"></td>
            <td class="tbl-main_center-bottom"></td>
            <td width="64" class="tbl-main_right-bottom-bg"></td>
        </tr>
        <tr>
            <td colspan="3" height="3"></td>
        </tr>
        </tbody>
    </table>
    <iframe id="chat-frame" height="100%" width="100%" frameborder="0" scrolling="no" src="{{ route('chat') }}"></iframe>
</div>

<style>
    #artifact_alt .aa-table {
        border-radius: 30px 30px 0 0;
        box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, 0.2);
        font-size: 11px;
    }
    .aa-tl {
        background: url(/img/bg/item_info/tbl-pop_corner-top-left.gif) no-repeat;
        width: 14px;
        height: 24px;
    }
    .aa-t {
        background: url(/img/bg/item_info/tbl-pop_top.gif);
        height: 24px;
    }
    .aa-tr {
        background: url(/img/bg/item_info/tbl-pop_corner-top-right.gif) no-repeat;
        width: 14px;
        height: 24px;
    }
    .aa-l {
        background: url(/img/bg/item_info/tbl-pop_left.gif) repeat-y;
        width: 14px;
    }
    .aa-r {
        background: url(/img/bg/item_info/tbl-pop_right.gif) repeat-y;
        width: 14px;
    }
    .aa-bl {
        background: url(/img/bg/item_info/tbl-pop_corner-bottom-left.gif) no-repeat;
        width: 14px;
        height: 5px;
    }
    .aa-b {
        background: url(/img/bg/item_info/tbl-pop_bottom.gif) repeat-x;
        height: 5px;
    }
    .aa-br {
        background: url(/img/bg/item_info/tbl-pop_corner-bottom-right.gif) no-repeat;
        width: 14px;
        height: 5px;
    }
    .list_dark {
        background-color: #F4BB8A;
    }
    .skill_list td {
        padding: 0 7px;
    }
    .redd, .redd * {
        color: #BA0000 !important;
    }
    .red, .red * {
        color: #d00000;
    }
    img {
        vertical-align: middle;
    }
    .b {
        font-weight: bold;
    }
</style>

<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0;top: 0"></div>

{{--<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 487px;top: 190px" art_id="AA_513733">--}}
{{--    <table width="300" border="0" cellspacing="0" cellpadding="0" style="background-color:#FBD4A4;" class="aa-table">--}}
{{--        <tbody>--}}
{{--        <tr>--}}
{{--            <td width="14" class="aa-tl"><img src="/img/icon/d.gif" width="14" height="24"><br></td>--}}
{{--            <td class="aa-t aa-table-t" align="center" style="vertical-align:middle"><b style="color:#990099">Драгоценный--}}
{{--                    аппарат обнуления</b></td>--}}
{{--            <td width="14" class="aa-tr"><img src="/img/icon/d.gif" width="14" height="24"><br></td>--}}
{{--        </tr>--}}
{{--        <tr>--}}
{{--            <td class="aa-l" style="padding:0;"></td>--}}
{{--            <td style="padding:0;">--}}
{{--                <table width="275" style=" margin: 3px" border="0" cellspacing="0" cellpadding="0" class="aa-table-t">--}}
{{--                    <tbody>--}}
{{--                    <tr>--}}
{{--                        <td align="center" valign="top" width="60">--}}
{{--                            <table width="60" height="60" cellpadding="0" cellspacing="0" border="0" style="margin: 2px"--}}
{{--                                   background="https://feo-dwar.com/images/data/artifacts/125846_79.jpg">--}}
{{--                                <tbody>--}}
{{--                                <tr>--}}
{{--                                    <td valign="bottom">&nbsp;</td>--}}
{{--                                </tr>--}}
{{--                                </tbody>--}}
{{--                            </table>--}}
{{--                        </td>--}}
{{--                        <td>--}}
{{--                            <div><img src="/images/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle">&nbsp;Амулеты--}}
{{--                            </div>--}}
{{--                            <div class="b red"><span title="Бриллиант"><img src="/images/m_dmd.gif" border="0"--}}
{{--                                                                            width="11" height="11"--}}
{{--                                                                            align="absmiddle"></span>&nbsp;25.00--}}
{{--                            </div>--}}
{{--                        </td>--}}
{{--                        <td>--}}
{{--                            <div><img src="images/tbl-shp_level-icon.gif" width="11" height="10" align="absmiddle">--}}
{{--                                Уровень <b class="red">1</b></div>--}}
{{--                        </td>--}}
{{--                    </tr>--}}
{{--                    </tbody>--}}
{{--                </table>--}}
{{--                <table class="aa-table-t" width="100%" cellpadding="0" cellspacing="0" border="0">--}}
{{--                    <tbody>--}}
{{--                    <tr class="skill_list list_dark">--}}
{{--                        <td colspan="2" class="redd b">Предмет нельзя передать!</td>--}}
{{--                    </tr>--}}
{{--                    <tr class="skill_list ">--}}
{{--                        <td colspan="2" class="dark b">Предмет нельзя сдать в скупку</td>--}}
{{--                    </tr>--}}
{{--                    <tr class="skill_list list_dark">--}}
{{--                        <td colspan="2"><b style="color: #0969a2;">Предмет нельзя «заморозить»</b></td>--}}
{{--                    </tr>--}}
{{--                    <tr class="skill_list ">--}}
{{--                        <td colspan="2">Загадочное устройство, собранное изобретателем. Если покрутить ручку, маленький--}}
{{--                            диск начинает вращаться вокруг большого. Судя по всему, это должно как-то воздействовать на--}}
{{--                            скрытые в теле магические силы.--}}
{{--                            <br><br>--}}
{{--                            При активации аппарата вы полностью обнулите <strong>дневной лимит убийства--}}
{{--                                монстров</strong>.--}}
{{--                            <br><br>--}}
{{--                            <i>Энергии устройства хватит на <strong>1 использование</strong>.</i></td>--}}
{{--                    </tr>--}}
{{--                    </tbody>--}}
{{--                </table>--}}
{{--            </td>--}}
{{--            <td class="aa-r" style="padding:0px"></td>--}}
{{--        </tr>--}}
{{--        <tr>--}}
{{--            <td class="aa-bl"></td>--}}
{{--            <td class="aa-b"><img src="/img/icon/d.gif" width="1" height="5"></td>--}}
{{--            <td class="aa-br"></td>--}}
{{--        </tr>--}}
{{--        </tbody>--}}
{{--    </table>--}}
{{--</div>--}}


{{--<style>--}}
{{--    #systemConfirm_div {--}}
{{--        z-index: 1100;--}}
{{--        position: fixed !important;--}}
{{--        border-color: #660000;--}}
{{--        position: absolute;--}}
{{--    }--}}
{{--    .popup_global_container {--}}
{{--        box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, 0.2);--}}
{{--        font-size: 11px;--}}
{{--    }--}}
{{--    .popup-top-left {--}}
{{--        position: relative;--}}
{{--        background: url({{ asset('img/bg/modal/popup-top-left.png') }}) left top no-repeat;--}}
{{--    }--}}
{{--    .popup-top-right {--}}
{{--        background: url({{ asset('img/bg/modal/popup-top-right.png') }}) right top no-repeat;--}}
{{--    }--}}
{{--    .popup-top-center {--}}
{{--        margin: 0 36px 0 17px;--}}
{{--        background: url({{ asset('img/bg/modal/popup-top-center.png') }}) left top repeat-x;--}}
{{--    }--}}
{{--    .popup_global_title {--}}
{{--        height: 24px;--}}
{{--        padding-top: 10px;--}}
{{--        color: #f5f4bf;--}}
{{--        font-weight: 700;--}}
{{--        text-align: center;--}}
{{--    }--}}
{{--    .popup_global_close_btn {--}}
{{--        position: absolute;--}}
{{--        right: -2px;--}}
{{--        top: -2px;--}}
{{--        width: 33px;--}}
{{--        height: 35px;--}}
{{--        background: url({{ asset('img/bg/modal/popup-close.png') }}) right top no-repeat;--}}
{{--        cursor: pointer;--}}
{{--    }--}}
{{--    .popup-left-center {--}}
{{--        position: relative;--}}
{{--        background: url({{ asset('img/bg/modal/popup-left-center.png') }}) left top repeat-y;--}}
{{--    }--}}
{{--    .popup-right-center {--}}
{{--        background: url({{ asset('img/bg/modal/popup-right-center.png') }}) right top repeat-y;--}}
{{--    }--}}
{{--    .popup_global_content {--}}
{{--        overflow: hidden;--}}
{{--        margin: 0 18px;--}}
{{--        background: url({{ asset('img/bg/modal/popup-main-bg.png') }}) center center;--}}
{{--    }--}}
{{--    .popup-left-bottom {--}}
{{--        background: url({{ asset('img/bg/modal/popup-left-bottom.png') }}) left bottom no-repeat;--}}
{{--    }--}}
{{--    .popup-right-bottom {--}}
{{--        background: url({{ asset('img/bg/modal/popup-right-bottom.png') }}) right bottom no-repeat;--}}
{{--    }--}}
{{--    .popup-bottom-center {--}}
{{--        height: 17px;--}}
{{--        margin: 0 18px;--}}
{{--        background: url({{ asset('img/bg/modal/popup-bottom-center.png') }}) center bottom repeat-x;--}}
{{--    }--}}
{{--    b.butt1, b.butt1.disabled {--}}
{{--        height: 38px;--}}
{{--        font-size: 26px;--}}
{{--        cursor: pointer;--}}
{{--        background: url({{ asset('img/bg/btn/tbl-btn2_c-left.png') }}) left 4px no-repeat;--}}
{{--        display: inline-block;--}}
{{--    }--}}
{{--    b.butt1 b, b.butt1.disabled b {--}}
{{--        height: 38px;--}}
{{--        font-size: 26px;--}}
{{--        cursor: pointer;--}}
{{--        background: url({{ asset('img/bg/btn/tbl-btn2_c-right.png') }}) right 4px no-repeat;--}}
{{--        display: inline-block;--}}
{{--    }--}}
{{--    b.butt1 input, b.butt1 button.butt1, b.butt1.disabled input, b.butt1.disabled button {--}}
{{--        height: 38px;--}}
{{--        border: 0;--}}
{{--        color: #f8dea4 !important;--}}
{{--        cursor: pointer;--}}
{{--        font-family: Tahoma;--}}
{{--        font-size: 11px !important;--}}
{{--        font-weight: 700;--}}
{{--        text-decoration: none;--}}
{{--        margin: 0 33px;--}}
{{--        background: transparent url({{ asset('img/bg/btn/tbl-btn2_center.png') }}) center top repeat-x;--}}
{{--        padding-bottom: 3px;--}}
{{--        outline: none;--}}
{{--    }--}}
{{--    #confirm_ms {--}}
{{--        color: #ba0000;--}}
{{--    }--}}
{{--</style>--}}


<div id="systemConfirm_close_div" class="error_div btn_sys_confirm_close" style="display:none; z-index: 1000;"></div>
<div class="popup_global_container" id="systemConfirm_div" style="z-index: 10010; position: absolute; display: none; width: 435px; top:0px; left: 0px;">
    <div class="popup-top-left">
        <div class="popup-top-right">
            <div class="popup-top-center">
                <div class="popup_global_title" id="systemConfirm_title"></div>
            </div>
        </div>
        <div class="popup_global_close_btn btn_sys_confirm_close"></div>
    </div>

    <div class="popup-left-center">
        <div class="popup-right-center">
            <div class="popup_global_content" style="padding: 20px;">
                <div id="confirm_ms" style="text-align: center;">

                </div>
                <div style="text-align: center;">
                    <b class="butt1 pointer " ><b><input value="OK" type="submit" onClick="if(document._submit)return false;document._submit=true;" style="width:50px" ID="btnOk"></b></b> <b class="butt1 btn_sys_confirm_close pointer " ><b><input value="{{ __('ОТМЕНА') }}" type="button" style="width:60px"></b></b>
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


<div id="error_div" class="error_div" style="display: none; z-index: 1000; width: 100%; height: 100vh;"></div>
<img src="{{ asset('data/img/close.png') }}" width="27" height="27" alt="{{ __('Выход') }}" title="{{ __('Выход из игры') }}"
     style="position: absolute; top: 0; right: 8px; z-index: 1005; cursor: pointer;" onclick="showLogoutConfirm()">

<div id="fullscreen_button" title="{{ __('Полноэкранный режим') }}"
     style="position: absolute; top: 50px; right: 3px; z-index: 1005; cursor: pointer;" onclick="toggleFullscreen()">
    <img id="fsc_img" src="{{ asset('data/img/fscreen.png') }}" width="20" height="20" alt="">
</div>

{{-- Панель смайлов (как smiles.php на проде): живёт в главном окне, чтобы ложиться поверх фреймов --}}
@php
    $chatSmiles = \App\Modules\Chat\Domain\Services\MessageRenderer::SMILES;
    $smilePages = array_chunk($chatSmiles, 40, true);
@endphp
<style>
    #smiles_panel {
        display: none;
        position: fixed;
        right: 8px;
        bottom: 50px;
        width: 356px;
        z-index: 1000;
        padding: 4px;
        border: 1px solid #6f4a24;
        background: url({{ asset('img/bg/bgg.gif') }});
        box-shadow: 2px 2px 8px rgba(0, 0, 0, .45);
    }
    .smiles-page { display: none; height: 220px; overflow: hidden; }
    .smiles-page.active { display: block; }
    .smiles-grid { width: 100%; border-collapse: collapse; border-spacing: 0; }
    .smiles-grid td {
        width: 40px;
        height: 40px;
        padding: 1px;
        border: 1px solid #C49485;
        text-align: center;
        vertical-align: middle;
        cursor: pointer;
    }
    .smiles-grid td:hover { background-color: #fff; }
    .smiles-grid td img { max-height: 40px; max-width: 40px; vertical-align: middle; border: 0; }
    .smiles-pager { margin-top: 4px; }
    .smiles-pager table { width: 100%; border-collapse: collapse; }
    .smiles-pager td { color: #8D2616; height: 17px; text-align: center; vertical-align: middle; padding: 0 1px; font-size: 11px; }
    .smiles-pager .lbl { font-weight: bold; white-space: nowrap; text-align: left; width: 10px; }
    .pg-num {
        width: 17px;
        height: 17px;
        cursor: pointer;
        background: url({{ asset('data/img/pg-inact.gif') }}) no-repeat center center;
    }
    .pg-num a { color: #8D2616; font-size: 9px; font-weight: bold; text-decoration: none; }
    .pg-num.active { background-image: url({{ asset('data/img/pg-act.gif') }}); }
    .pg-num.active a { color: #FFF3D2; }
    .pg-arrow { cursor: pointer; vertical-align: middle; }
</style>
<div id="smiles_panel">
    @foreach($smilePages as $p => $pageSmiles)
        <div class="smiles-page{{ $p === 0 ? ' active' : '' }}" data-page="{{ $p }}">
            <table class="smiles-grid">
                @foreach(array_chunk($pageSmiles, 8, true) as $row)
                    <tr>
                        @foreach($row as $code => $img)
                            <td onclick="pickSmile('{{ $code }}')" title="{{ $code }}"><img src="{{ asset('data/smiles/' . $img) }}" alt="{{ $code }}"></td>
                        @endforeach
                        @for($i = count($row); $i < 8; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    <div class="smiles-pager">
        <table>
            <tbody>
            <tr>
                <td class="lbl"><nobr>{{ __('Страницы:') }}&nbsp;</nobr></td>
                @foreach($smilePages as $p => $pageSmiles)
                    <td class="pg-num{{ $p === 0 ? ' active' : '' }}" data-page="{{ $p }}" onclick="smilesPage({{ $p }})"><a href="#" onclick="return false;">{{ $p + 1 }}</a></td>
                @endforeach
                <td style="text-align: left;"></td>
                <td width="1%" nowrap style="text-align: right;">
                    <img id="smiles-prev" class="pg-arrow" src="{{ asset('data/img/p-left-gray.gif') }}" width="29" height="17" title="{{ __('Предыдущая') }}" onclick="smilesPageShift(-1)">
                    <img src="{{ asset('data/img/pg-act.gif') }}" width="17" height="17" style="vertical-align: middle;">
                    <img id="smiles-next" class="pg-arrow" src="{{ asset('data/img/p-right-red.gif') }}" width="29" height="17" title="{{ __('Следующая') }}" onclick="smilesPageShift(1)">
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<script>
    var smilesCurrentPage = 0;
    var smilesPagesTotal = {{ count($smilePages) }};

    function toggleSmiles() {
        var panel = document.getElementById('smiles_panel');
        panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
    }

    function hideSmiles() {
        document.getElementById('smiles_panel').style.display = 'none';
        // отжать кнопку смайлов в нижней панели чата
        try {
            var chatFrame = document.getElementById('chat-frame');
            var bottomFrame = chatFrame.contentDocument.getElementById('bottom-frame');
            bottomFrame.contentWindow.chatResetSmileBtn();
        } catch (e) {}
    }

    function pickSmile(code) {
        try {
            var chatFrame = document.getElementById('chat-frame');
            var bottomFrame = chatFrame.contentDocument.getElementById('bottom-frame');
            bottomFrame.contentWindow.postMessage({ type: 'insertItem', code: code + ' ' }, '*');
        } catch (e) {}
    }

    function smilesPage(n) {
        if (n < 0 || n >= smilesPagesTotal) return;
        smilesCurrentPage = n;
        document.querySelectorAll('.smiles-page').forEach(function (p) {
            p.classList.toggle('active', parseInt(p.dataset.page) === n);
        });
        document.querySelectorAll('.pg-num').forEach(function (p) {
            p.classList.toggle('active', parseInt(p.dataset.page) === n);
        });
        document.getElementById('smiles-prev').src = n > 0
            ? '{{ asset('data/img/p-left-red.gif') }}'
            : '{{ asset('data/img/p-left-gray.gif') }}';
        document.getElementById('smiles-next').src = n < smilesPagesTotal - 1
            ? '{{ asset('data/img/p-right-red.gif') }}'
            : '{{ asset('data/img/p-right-gray.gif') }}';
    }

    function smilesPageShift(d) {
        smilesPage(smilesCurrentPage + d);
    }

    document.addEventListener('click', function (e) {
        var panel = document.getElementById('smiles_panel');
        if (panel.style.display === 'block' && !panel.contains(e.target)) {
            hideSmiles();
        }
    });
</script>

@include('interface::partials.map-settings-modal')
@include('interface::partials.chat-time-settings-modal')
@include('interface::partials.chat-afk-modal')
@include('interface::partials.chat-help-modal')

<div id="logout_confirm_overlay" style="display: none; position: fixed; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.45); z-index: 1100;" onclick="hideLogoutConfirm()"></div>
<div id="logout_confirm" class="popup_global_container" style="display: none; position: fixed; left: 50%; top: 30%; width: 380px; margin-left: -190px; z-index: 1101;">
    <div class="popup-top-left">
        <div class="popup-top-right">
            <div class="popup-top-center">
                <div class="popup_global_title">{{ __('Выход из игры') }}</div>
            </div>
        </div>
        <div class="popup_global_close_btn" onclick="hideLogoutConfirm();"></div>
    </div>
    <div class="popup-left-center">
        <div class="popup-right-center">
            <div class="popup_global_content" style="padding: 20px;">
                <div style="text-align: center;">
                    <b>{{ __('Вы уверены, что хотите выйти из игры?') }}</b>
                </div>
                <div style="margin-top: 25px; text-align: center;">
                    <b class="butt1 pointer"><b><input value="{{ __('ui.exit') }}" type="button" onclick="confirmLogout();" style="width: 100px;"></b></b>
                    <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="hideLogoutConfirm();" style="width: 100px;"></b></b>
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

<style>
    #game-message-items { margin: 8px 0 0; padding: 2px; list-style: none; overflow-x: auto; }
    #game-message-items:not([hidden]) { display: flex; justify-content: safe center; gap: 5px; }
    #game-message-items li {
        position: relative;
        flex: 0 0 72px;
        height: 71px;
        background: url('/main/images/user-reward-frame.png') no-repeat;
    }
    #game-message-items li:focus-visible { outline: 2px solid #7d390e; }
    #game-message-items img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; object-fit: contain; }
    #game-message-items .bpdig {
        position: absolute;
        left: 7px;
        bottom: 6px;
        padding: 0 3px;
        color: #fff;
        background: rgba(55, 25, 8, .82);
        font-weight: bold;
        line-height: 14px;
    }
</style>
<div id="game-message-overlay" class="error_div" style="display:none;z-index:1002;"></div>
<div id="game-message-modal" role="dialog" aria-modal="true" aria-labelledby="game-message-title" aria-describedby="game-message-content" style="display:none;position:fixed;z-index:1003;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:400px;">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="game-message-title"></div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeGameMessageModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:14px 18px 10px;">
                    <div id="game-message-item" hidden style="width:60px;height:60px;padding:5px 6px 6px;margin:0 auto 4px;background:url('{{ asset('main/images/user-reward-frame.png') }}') no-repeat;">
                        <img width="60" height="60" style="display:block;object-fit:contain;" alt="">
                    </div>
                    <div id="game-message-content" style="text-align:center;font-size:12px;line-height:1.45;color:#2a1a0e;white-space:pre-wrap;overflow-wrap:anywhere;"></div>
                    <ul id="game-message-items" aria-labelledby="game-message-content" hidden></ul>
                    <div id="game-message-actions" style="margin:14px 0 4px;text-align:center;"></div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
    </div>
</div>

<script>
    function showLogoutConfirm() {
        document.getElementById('logout_confirm_overlay').style.display = 'block';
        document.getElementById('logout_confirm').style.display = 'block';
    }

    function hideLogoutConfirm() {
        document.getElementById('logout_confirm_overlay').style.display = 'none';
        document.getElementById('logout_confirm').style.display = 'none';
    }

    function confirmLogout() {
        GameActionRequest.submit(@js(route('logout')));
    }

    function confirmDungeonExit(form, message, title) {
        openGameMessageModal({
            title: title || @js(__('Выход из данжа')),
            message: message,
            actions: [
                { label: @js(__('ui.exit')), onClick: function () {
                    closeGameMessageModal();
                    if (form.isConnected) HTMLFormElement.prototype.submit.call(form);
                } },
                { label: @js(__('ui.cancel')), onClick: closeGameMessageModal },
            ],
        });
        return false;
    }

    function toggleFullscreen() {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else {
            document.documentElement.requestFullscreen();
        }
    }

    // Иконка меняется и при выходе по Esc
    document.addEventListener('fullscreenchange', function () {
        document.getElementById('fsc_img').src = document.fullscreenElement
            ? '{{ asset('data/img/fscreen2.png') }}'
            : '{{ asset('data/img/fscreen.png') }}';
    });
</script>

@include('interface::partials.error-modal')

<script language="javaScript" src="{{ asset('js/common.js') }}"></script>
<script src="{{ asset('js/game-shortcuts.js') }}?v={{ filemtime(public_path('js/game-shortcuts.js')) }}"></script>

<script>
    function gebi(id){
        return document.getElementById(id)
    }
</script>
<script>
    GameShortcuts.init({
        frameId: 'game-frame',
        hotkeys: (window.gameSettings || {}).hotkeys,
        magicHotkeys: (window.gameSettings || {}).magic_hotkeys,
        handleModalKey: function (event) { return handleGameModalKey(event); },
        routes: {
            backpack: '{{ route('backpack') }}',
            magicSkill: '{{ url('/magic-skill?group=magic_skill') }}',
            character: '{{ route('character') }}',
            location: '{{ route('location') }}',
        },
        navigate: toLocation,
        useHotbarSlot: function (slotNumber) {
            if (typeof useAbility !== 'function') return false;
            const slot = document.querySelector('#hotbar-slots [data-slot="' + slotNumber + '"]');
            if (!slot || slot.classList.contains('empty')) return false;
            useAbility(slotNumber);
            return true;
        },
        openMap: function () {
            toggleMap(false);
            toLocation('{{ route('maps') }}');
        },
    });

    // Обработка сообщений от игрового iframe
    window.addEventListener('message', function (event) {
        const gameWindow = document.getElementById('game-frame')?.contentWindow;
        if (event.origin !== window.location.origin || (event.source !== window && event.source !== gameWindow)) return;
        if (typeof event.data?.url === 'string') toLocation(event.data.url);
    });

    function sendDataToGame(url) {
        return toLocation(url);
    }

    function toLocation(url) {
        const destination = GameActionRequest.sameOriginUrl(url);
        if (!destination) return false;

        const isAction = GameActionRequest.isAction(destination);
        if (isAction) {
            const now = Date.now();
            if (parent.actionRequestLockedUntil > now) {
                return false;
            }

            // Серверный cooldown — 1 секунда. Запас учитывает доставку
            // запроса, поэтому повторный клик не превращается в HTTP 429.
            // Переход в погоду (метель/попутный ветер) блокируется на свою длительность.
            const isMove = destination.pathname.startsWith('/location/move/');
            parent.actionRequestLockedUntil = now + (isMove && parent.moveCooldownDuration > 0 ? parent.moveCooldownDuration : 1200);
        }

        const gameFrame = document.getElementById('game-frame');
        gameFrame.contentWindow.hideItemTooltip?.();
        const tooltip = document.getElementById('artifact_alt');
        if (tooltip) {
            tooltip.style.display = 'none';
            tooltip.removeAttribute('data-id');
        }
        if (isAction) {
            const travel = gameFrame.contentWindow.travelToLocation;
            if (destination.pathname.startsWith('/location/') && typeof travel === 'function') {
                return travel(destination.href);
            }
            return GameActionRequest.submit(destination, gameFrame.name);
        }

        gameFrame.contentWindow.location.href = destination.href;

        return true;
    }

    function updateIframeWho() {
        const iframeWho = document.getElementById('who-frame');
        iframeWho.src = iframeWho.src;
    }

    function refreshChatChannels() {
        const chatFrame = document.getElementById('chat-frame');
        if (chatFrame) chatFrame.src = chatFrame.src;
    }
</script>

<script>
    function goTo(direction) {
        const directions = ['up', 'down', 'north', 'west', 'east', 'south'];

        if (!directions.includes(direction)) {
            console.error('Invalid direction:', direction);
            return;
        }

        const routes = {
            up: "{{ route('move-to', ['direction' => 'up']) }}",
            down: "{{ route('move-to', ['direction' => 'down']) }}",
            north: "{{ route('move-to', ['direction' => 'north']) }}",
            west: "{{ route('move-to', ['direction' => 'west']) }}",
            east: "{{ route('move-to', ['direction' => 'east']) }}",
            south: "{{ route('move-to', ['direction' => 'south']) }}",
        };

        return toLocation(routes[direction]);
    }

    // Начальное состояние отдано вместе со страницей; последующие обновления приходят по WebSocket.
    const userId = @js((int) (auth()->id() ?? 0));
    const userChannelName = 'App.Models.User.' + userId;
    let hasUnreadMail = @js((bool) ($hasUnreadMail ?? false));
    let mailboxChannel = null;

    function applyUnreadMailState(hasUnread) {
        hasUnreadMail = Boolean(hasUnread);
        const menuFrame = document.getElementById('menu-frame');
        menuFrame?.contentWindow?.blinkButton?.('post', hasUnreadMail);
    }

    function subscribeToMailboxUnread() {
        if (! window.Echo || userId <= 0 || mailboxChannel) return;

        mailboxChannel = window.Echo.private(userChannelName)
            .listen('.post.unread.updated', event => {
                applyUnreadMailState(event.has_unread);
                if (event.new_letter) window.GameAudio?.event('mail');
            });
    }

    // Регенерация и периодические эффекты обрабатываются серверным scheduler.
    // WebSocket доставляет готовое состояние во все игровые фреймы.
    const playerId = @js((int) (auth()->user()?->player_id ?? 0));
    const playerStateChannelName = 'player.' + playerId;
    const playerStateFallbackInterval = 30000;
    const playerPresenceInterval = 120000;
    const playerHeartbeatUrl = @json(route('player.heartbeat', [], false));
    let playerHeartbeatInFlight = false;
    let playerStateFallbackTimer = null;
    let playerPresenceTimer = null;
    let playerStateChannel = null;
    let onlinePresenceChannel = null;
    let onlinePresenceReady = false;
    let onlinePresenceLocationId = @js((int) (auth()->user()?->location_id ?? 0));
    const onlinePresenceUsers = new Map();
    const positionsUpdatedDuringSync = new Set();

    function applyPlayerState(state) {
        if (!state) return;

        const message = {
            type: 'playerState',
            hp: state.hp,
            mp: state.mp,
            effects: state.effects,
            effectDamage: state.effect_damage,
            serverTime: state.server_time,
        };

        sendToFrame('character-frame', message, window.location.origin);
        updateLockpickingHealthWarning(state.hp);
        const gameFrame = document.getElementById('game-frame');
        gameFrame?.contentWindow?.postMessage(message, window.location.origin);

        if (state.detention_url) {
            const isMapOverview = gameFrame?.contentWindow?.location.href.includes(@js(route('maps')));
            if (gameFrame?.contentWindow && !isMapOverview && !gameFrame.contentWindow.location.href.includes(state.detention_url)) {
                gameFrame.contentWindow.location.replace(state.detention_url);
            }
        } else if (state.prison_released_url) {
            gameFrame?.contentWindow?.location.replace(state.prison_released_url);
        }

        if (state.dead && state.death_url && gameFrame?.contentWindow) {
            if (state.death_message) {
                showErrorIframe(state.death_message);
            }

            gameFrame.contentWindow.location.replace(state.death_url);
        }
    }

    async function syncPlayerState() {
        if (playerHeartbeatInFlight) return;

        playerHeartbeatInFlight = true;

        try {
            const response = await GameActionRequest.request(playerHeartbeatUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) return;

            applyPlayerState(await response.json());
        } catch (error) {
            // WebSocket или следующий fallback-запрос восстановит состояние.
        } finally {
            playerHeartbeatInFlight = false;
        }
    }

    function startPlayerStateFallback() {
        if (playerStateFallbackTimer !== null) return;
        playerStateFallbackTimer = window.setInterval(syncPlayerState, playerStateFallbackInterval);
    }

    function stopPlayerStateFallback() {
        if (playerStateFallbackTimer === null) return;
        window.clearInterval(playerStateFallbackTimer);
        playerStateFallbackTimer = null;
    }

    function sendPlayerPresence() {
        if (!playerStateChannel) return;
        playerStateChannel.whisper('player-presence', {sent_at: Date.now()});
        syncPublicOnlineCount();
    }

    function startPlayerPresence() {
        if (playerPresenceTimer !== null) return;
        sendPlayerPresence();
        playerPresenceTimer = window.setInterval(sendPlayerPresence, playerPresenceInterval);
    }

    function stopPlayerPresence() {
        if (playerPresenceTimer === null) return;
        window.clearInterval(playerPresenceTimer);
        playerPresenceTimer = null;
    }

    function subscribeToPlayerState() {
        if (!window.Echo || playerId <= 0) {
            startPlayerStateFallback();
            return;
        }

        playerStateChannel = window.Echo.private(playerStateChannelName)
            .listen('.player.state.updated', function (event) {
                applyPlayerState(event.state);
            })
            .subscribed(function () {
                startPlayerPresence();
            });

        const connection = window.Echo.connector?.pusher?.connection;
        if (!connection) {
            startPlayerStateFallback();
            return;
        }

        connection.bind('connected', function () {
            stopPlayerStateFallback();
            syncPlayerState();
        });
        connection.bind('disconnected', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });
        connection.bind('unavailable', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });
        connection.bind('failed', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });

        if (connection.state === 'connected') {
            stopPlayerStateFallback();
        } else {
            startPlayerStateFallback();
        }
    }

    function normalizeOnlineUser(user) {
        if (!user || Number(user.id) <= 0) return null;

        return {
            id: Number(user.id),
            name: String(user.name || ''),
            lvl: Number(user.lvl || 0),
            location_id: Number(user.location_id || 0),
            location_scope: user.location_scope ?? null,
            time: String(user.time || ''),
            last_online_at: user.last_online_at ?? user.lastOnlineAt ?? null,
            is_online: true,
            clan_id: user.clan_id ? Number(user.clan_id) : null,
            clan_name: user.clan_name || null,
            clan_icon: user.clan_icon || null,
            chat_mute_title: user.chat_mute_title || null,
            chat_mute_expires_at: user.chat_mute_expires_at || null,
            is_detained: user.is_detained === true,
            detention_release_at: user.detention_release_at || null,
            injury_expires_at: user.injury_expires_at || null,
            afk_since: user.afk_since || null,
            afk_message: user.afk_message || null,
            info_url: user.info_url || ('{{ url('/info/u') }}/' + Number(user.id)),
        };
    }

    const onlinePresenceSubscribers = new Set();

    function sendOnlinePresenceSnapshot(targetWindow = null) {
        if (!onlinePresenceReady) return;

        const users = Array.from(onlinePresenceUsers.values())
            .sort((left, right) => left.name.localeCompare(right.name, 'ru'));
        const message = {
            type: 'onlinePresenceSnapshot',
            count: users.length,
            viewerLocationId: onlinePresenceLocationId,
            users,
        };

        if (targetWindow) {
            targetWindow.postMessage(message, window.location.origin);
            return;
        }

        try {
            const chatFrame = document.getElementById('chat-frame');
            const whoFrame = chatFrame?.contentDocument?.getElementById('who-frame');
            if (whoFrame?.contentWindow && !onlinePresenceSubscribers.has(whoFrame.contentWindow)) {
                whoFrame.contentWindow.postMessage(message, window.location.origin);
            }
        } catch (error) {
            // Фрейм списка ещё не загрузился; он запросит снимок после загрузки.
        }

        // Окна, запросившие снимок (боковая карта — resources/js/map-frame), получают и все обновления.
        onlinePresenceSubscribers.forEach(function (subscriber) {
            try {
                if (subscriber.closed) {
                    onlinePresenceSubscribers.delete(subscriber);
                    return;
                }
                subscriber.postMessage(message, window.location.origin);
            } catch (error) {
                onlinePresenceSubscribers.delete(subscriber);
            }
        });
    }

    function syncPublicOnlineCount() {
        if (!onlinePresenceReady || !onlinePresenceChannel || onlinePresenceUsers.size === 0) return;

        const leaderId = Math.min(...onlinePresenceUsers.keys());
        if (Number(userId) === leaderId) {
            onlinePresenceChannel.whisper('online-count-sync', {});
        }
    }

    function applyOnlineLocation(event) {
        const movedId = Number(event.user_id);
        const locationId = Number(event.location_id);
        const onlineUser = onlinePresenceUsers.get(movedId);
        if (!onlineUser) return;

        onlineUser.location_id = locationId;
        if (Number(event.lvl) > 0) onlineUser.lvl = Number(event.lvl);
        onlineUser.location_scope = event.location_scope ?? null;
        if (movedId === Number(userId) && locationId > 0) onlinePresenceLocationId = locationId;
    }

    function subscribeToOnlinePresence() {
        if (!window.Echo || userId <= 0 || onlinePresenceChannel) return;

        const connection = window.Echo.connector?.pusher?.connection;
        connection?.bind('state_change', function ({ current }) {
            if (current !== 'connected' && onlinePresenceReady) {
                onlinePresenceUsers.clear();
                sendOnlinePresenceSnapshot();
                onlinePresenceReady = false;
            }
        });

        onlinePresenceChannel = window.Echo.join('online')
            .here(function (users) {
                onlinePresenceReady = false;
                onlinePresenceUsers.clear();
                positionsUpdatedDuringSync.clear();
                users.forEach(function (user) {
                    const normalized = normalizeOnlineUser(user);
                    if (normalized) onlinePresenceUsers.set(normalized.id, normalized);
                });
                onlinePresenceChannel.whisper('online-location-sync', {});
            })
            .joining(function (user) {
                const normalized = normalizeOnlineUser(user);
                if (normalized) {
                    onlinePresenceUsers.set(normalized.id, normalized);
                    if (!onlinePresenceReady) positionsUpdatedDuringSync.add(normalized.id);
                }
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .leaving(function (user) {
                onlinePresenceUsers.delete(Number(user.id));
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .listen('.online.player.moved', function (event) {
                if (!onlinePresenceReady) positionsUpdatedDuringSync.add(Number(event.user_id));
                applyOnlineLocation(event);
                sendOnlinePresenceSnapshot();
            })
            .listen('.online.locations.snapshot', function (event) {
                if (onlinePresenceReady || !Array.isArray(event.locations)) return;
                for (const location of event.locations) {
                    if (!positionsUpdatedDuringSync.has(Number(location.user_id))) applyOnlineLocation(location);
                }
                positionsUpdatedDuringSync.clear();
                onlinePresenceReady = true;
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .listen('.communication.mute.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (!onlineUser) return;

                onlineUser.chat_mute_title = event.chat_mute_title || null;
                onlineUser.chat_mute_expires_at = event.chat_mute_expires_at || null;
                onlinePresenceUsers.set(Number(event.user_id), onlineUser);
                sendOnlinePresenceSnapshot();
            })
            .listen('.chat.afk.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (onlineUser) {
                    onlineUser.afk_since = event.afk_since || null;
                    onlineUser.afk_message = event.afk_message || null;
                    onlinePresenceUsers.set(Number(event.user_id), onlineUser);
                    sendOnlinePresenceSnapshot();
                }
                // Своё АФК (вкл. автоотключение при действии) — синхронизируем кнопку в чате.
                if (Number(event.user_id) === Number(window.chatAfkViewerId)) {
                    window.syncChatAfkState?.({ enabled: !!event.afk_since, message: event.afk_message || null });
                }
            })
            .listen('.online.player.status.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (!onlineUser) return;

                if (Number(event.lvl) > 0) onlineUser.lvl = Number(event.lvl);
                if (typeof event.is_detained === 'boolean') {
                    onlineUser.is_detained = event.is_detained;
                    onlineUser.detention_release_at = event.detention_release_at || null;
                }
                if (event.injury_expires_at && (!onlineUser.injury_expires_at
                    || Date.parse(event.injury_expires_at) > Date.parse(onlineUser.injury_expires_at))) {
                    onlineUser.injury_expires_at = event.injury_expires_at;
                }
                sendOnlinePresenceSnapshot();
            });
    }

    function refreshOnlinePresenceLocation(locationId) {
        const nextLocationId = Number(locationId || 0);
        if (nextLocationId <= 0 || nextLocationId === onlinePresenceLocationId) return;

        onlinePresenceLocationId = nextLocationId;
        sendOnlinePresenceSnapshot();
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin || !event.data) return;

        if (event.data.type === 'requestOnlinePresence') {
            if (event.source) onlinePresenceSubscribers.add(event.source);
            sendOnlinePresenceSnapshot(event.source);
        } else if (event.data.type === 'playerLocationChanged') {
            refreshOnlinePresenceLocation(event.data.locationId);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const menuFrame = document.getElementById('menu-frame');
        menuFrame?.addEventListener('load', () => applyUnreadMailState(hasUnreadMail));
        applyUnreadMailState(hasUnreadMail);
        subscribeToMailboxUnread();
        syncPlayerState();
        subscribeToPlayerState();
        subscribeToOnlinePresence();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncPlayerState();
    });
    window.addEventListener('pagehide', function () {
        stopPlayerPresence();
        if (window.Echo && playerId > 0) window.Echo.leave(playerStateChannelName);
        if (window.Echo && onlinePresenceChannel) window.Echo.leave('online');
    });

    function attackMonster(id, monsterId, action) {
        let target = null;
        let gameWindow = null;
        try {
            gameWindow = document.getElementById('game-frame')?.contentWindow;
            target = gameWindow?.battleTarget ?? null;
            if (typeof gameWindow?.submitBattleAttack === 'function') {
                return gameWindow.submitBattleAttack(id, monsterId, action);
            }
        } catch (e) {}

        let routeTemplate = target?.attackUrlTemplate || "{{ route('fight.attack', ['id' => ':id', 'monsterId' => ':monsterId', 'action' => ':action']) }}";
        if (target?.attackUrlTemplate) {
            routeTemplate = routeTemplate.replace('__MONSTER__', monsterId).replace('__ACTION__', action);
        } else {
            routeTemplate = routeTemplate.replace(':id', id).replace(':monsterId', monsterId).replace(':action', action);
        }

        return toLocation(routeTemplate);
    }

    function navigateGameAction(url) {
        if (!toLocation(url)) return false;

        startCooldown();

        return false;
    }

    // Глобальні змінні в головному вікні (parent)
    if (typeof parent.isCooldown === 'undefined') {
        parent.isCooldown = false;
    }
    if (typeof parent.cooldownDuration === 'undefined') {
        parent.cooldownDuration = 1200;
    }
    parent.actionRequestLockedUntil = parent.actionRequestLockedUntil || 0;

    parent.pendingAction = null;

    function queueAction(fn) {
        if (!parent.isCooldown) {
            fn();
        } else {
            parent.pendingAction = fn;
        }
    }

    /**
     * Доступно ли направление на локации, которая открыта в игровом фрейме
     * ПРЯМО СЕЙЧАС. Вызывается в момент запуска отложенного перехода, поэтому
     * читает уже новую локацию, а не ту, где игрок нажал клавишу.
     */
    function isMoveAvailable(direction) {
        try {
            const moves = document.getElementById('game-frame')?.contentWindow?.availableMoves;

            // Во фрейме открыта не локация (магазин, кузня и т.п.) — не мешаем.
            return Array.isArray(moves) ? moves.includes(direction) : true;
        } catch (e) {
            return true;
        }
    }

    /**
     * Кулдаун может кончиться раньше, чем догрузится новая локация: тогда
     * availableMoves ещё от старой страницы. Ждём загрузку фрейма, но не
     * дольше страховочного таймаута.
     */
    function whenGameFrameReady(callback) {
        const frame = document.getElementById('game-frame');
        if (!frame) return callback();

        let done = false;
        let timer = null;
        const run = () => {
            if (done) return;
            done = true;
            clearTimeout(timer);
            frame.removeEventListener('load', run);
            callback();
        };

        try {
            if (frame.contentDocument?.readyState === 'complete') return run();
        } catch (e) {
            return run();
        }

        frame.addEventListener('load', run);
        timer = setTimeout(run, 2000);
    }

    /**
     * Переход с учётом кулдауна. Отложенный переход проверяет направление
     * повторно: если на новой локации такого выхода нет — молча отменяем,
     * вместо перехода с ошибкой «невозможно перейти».
     */
    // «Догонка» перехода — настройка игрока catch_up_actions (по умолчанию выключена). Выключена: пока идёт кулдаун,
    // нажатие (или зажатая клавиша) не откладывается и не срабатывает после его окончания — оно игнорируется.
    const MOVE_CATCH_UP_ENABLED = Boolean((window.gameSettings || {}).catch_up_actions);

    function queueMove(direction) {
        if (!MOVE_CATCH_UP_ENABLED && parent.isCooldown) return;

        parent.queueAction(() => {
            whenGameFrameReady(() => {
                if (!isMoveAvailable(direction)) return;

                if (parent.goTo(direction) !== false) {
                    // Погода (метель/попутный ветер) меняет длительность только перехода, не атаки
                    parent.startCooldown(parent.moveCooldownDuration || null);
                }
            });
        });
    }

    /**
     * Атака с учётом кулдауна. Цель берётся из боевой страницы, открытой во
     * фрейме ПРЯМО СЕЙЧАС: отложенный удар срабатывает уже в другом раунде,
     * где id монстра может быть другим, а бой — вообще закончиться.
     */
    function queueAttack(action) {
        parent.queueAction(() => {
            whenGameFrameReady(() => {
                let target = null;
                try {
                    target = document.getElementById('game-frame')?.contentWindow?.battleTarget ?? null;
                } catch (e) {
                    return;
                }

                // Бой уже не идёт (монстр убит, побег, смерть) — молча отменяем.
                if (!target) return;

                if (parent.attackMonster(target.battleId, target.monsterId, action) !== false) {
                    parent.startCooldown();
                }
            });
        });
    }

    function startCooldown(durationMs = null) {
        const duration = durationMs > 0 ? durationMs : parent.cooldownDuration;
        const heroFrame = document.getElementById('character-frame');
        if (!heroFrame) return console.error('Iframe #character-frame не знайдено');

        const heroWindow = heroFrame.contentWindow;
        if (!heroWindow || !heroWindow.document) return console.error('Не вдалося отримати hero iframe');

        const heroDocument = heroWindow.document;
        const cooldownBar = heroDocument.getElementById('cooldownBar');

        if (!cooldownBar) return console.error('Не знайдено елемент cooldownBar');

        // Новая задержка заменяет текущую: таймеры прежней (например, короткой от клика по переходу,
        // который закончился увязанием в трясине) уже не снимают блокировку.
        const generation = parent.cooldownGeneration = (parent.cooldownGeneration || 0) + 1;

        parent.isCooldown = true;
        parent.window.dispatchEvent(new CustomEvent('cooldown:start'));

        cooldownBar.classList.remove('filling');
        cooldownBar.style.transition = 'none';
        cooldownBar.style.width = '0%';

        setTimeout(() => {
            if (generation !== parent.cooldownGeneration) return;
            cooldownBar.style.transition = `width ${duration}ms linear`;
            cooldownBar.classList.add('filling');
            cooldownBar.style.width = '100%';

            setTimeout(() => {
                if (generation !== parent.cooldownGeneration) return;
                parent.isCooldown = false;
                parent.window.dispatchEvent(new CustomEvent('cooldown:end'));

                if (parent.pendingAction) {
                    const action = parent.pendingAction;
                    parent.pendingAction = null;
                    action();
                }
            }, duration);
        }, 50);

        return parent.isCooldown;
    }


    function sendToFrame(frameIdOrName, data, origin = '*') {
        try {
            const topWin = window.top;
            if (!topWin || !topWin.document) {
                console.error('❌ Нет доступа к top окну');
                return false;
            }

            // 1️⃣ Поиск iframe в top
            let frame =
                topWin.document.getElementById(frameIdOrName) ||
                topWin.frames[frameIdOrName];

            if (frame && frame.contentWindow) {
                frame.contentWindow.postMessage(data, origin);
                return true;
            }

            // 2️⃣ Поиск iframe внутри interface-frame
            const interfaceFrame = topWin.document.getElementById('interface-frame');
            if (interfaceFrame && interfaceFrame.contentWindow) {
                const interfaceDoc =
                    interfaceFrame.contentDocument ||
                    interfaceFrame.contentWindow.document;

                console.log(interfaceDoc);

                // по id
                frame = interfaceDoc.getElementById(frameIdOrName);

                if (frame && frame.contentWindow) {
                    frame.contentWindow.postMessage(data, origin);
                    return true;
                }

                // по name
                frame = interfaceFrame.contentWindow.frames[frameIdOrName];
                if (frame) {
                    frame.postMessage(data, origin);
                    return true;
                }
            }

            // The sidebar map may be disabled in the player's settings.
            if (frameIdOrName === 'map-frame') return false;
            console.error(`❌ iframe "${frameIdOrName}" не найден`);
            return false;

        } catch (err) {
            console.error('⚠️ Ошибка при sendToFrame:', err);
            return false;
        }
    }

    const currentLocationId = {{ auth()->user()->location_id }};
    sendToFrame('map-frame', { currentLocationId });
</script>

@if(auth()->user()->is_admin)
    <style>
        .admin-tools-menu {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 10px;
            justify-items: center;
            padding: 12px 0 10px;
        }
        .admin-tools-form {
            display: grid;
            gap: 8px;
            color: #2a1a0e;
            font-size: 11px;
        }
        .admin-tools-field label {
            display: block;
            margin-bottom: 3px;
            color: #5b2d17;
            font-weight: bold;
        }
        .admin-tools-field input,
        .admin-tools-field select,
        .admin-tools-field textarea {
            width: 100%;
            padding: 4px 6px;
            box-sizing: border-box;
            border: 1px solid #9d7a58;
            background: #f7ead0;
            color: #2a1a0e;
            font: 11px Tahoma, Arial, sans-serif;
        }
        .admin-tools-field textarea {
            min-height: 55px;
            resize: vertical;
        }
        .admin-tools-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 4px;
        }
        .admin-tools-message {
            display: none;
            padding: 6px 8px;
            border: 1px solid #c8a56d;
            background: #f8e9bd;
            color: #5a3b20;
            text-align: center;
        }
        .admin-tools-message.is-error {
            border-color: #a24a3c;
            background: #f4d2c7;
            color: #7d180d;
        }
    </style>

    <div id="admin-tools-overlay" class="error_div" style="display:none;z-index:1022;" onclick="closeAdminToolsModal()"></div>
    <div id="admin-tools-modal" style="display:none;position:fixed;z-index:1023;left:50%;top:50%;transform:translate(-50%,-50%);">
        <div class="popup_global_container" style="width:440px;max-width:calc(100vw - 24px);">
            <div class="popup-top-left">
                <div class="popup-top-right">
                    <div class="popup-top-center">
                        <div class="popup_global_title" id="admin-tools-title">{{ __('Админ') }}</div>
                    </div>
                </div>
                <div class="popup_global_close_btn" onclick="closeAdminToolsModal()"></div>
            </div>
            <div class="popup-left-center">
                <div class="popup-right-center">
                    <div class="popup_global_content" style="padding:10px 18px 5px;">
                        <div id="admin-tools-menu" class="admin-tools-menu" style="display:none;">
                            <b class="butt1 pointer"><b><input value="{{ __('Телепорт') }}" type="button" onclick="showAdminToolsPanel('teleport')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Наложить молчание') }}" type="button" onclick="showAdminToolsPanel('mute')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Темница') }}" type="button" onclick="showAdminToolsPanel('detain')"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('Снять наказание') }}" type="button" onclick="showAdminToolsPanel('pardon')"></b></b>
                        </div>

                        <form id="admin-tools-teleport" class="admin-tools-form" style="display:none;" onsubmit="submitAdminTeleport(event)">
                            <div class="admin-tools-field">
                                <label for="admin-teleport-user">{{ __('Игрок') }}</label>
                                <select id="admin-teleport-user" name="user_id" required>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}" @selected($adminToolUser->id === auth()->id())>{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-teleport-location">{{ __('Номер локации') }}</label>
                                <input id="admin-teleport-location" name="location_id" type="number" min="1" step="1" inputmode="numeric" required>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Телепортировать') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-detain" class="admin-tools-form" style="display:none;" onsubmit="submitAdminDetain(event)">
                            <div class="admin-tools-field">
                                <label for="admin-detain-user">{{ __('Игрок') }}</label>
                                <select id="admin-detain-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-prison">{{ __('Темница') }}</label>
                                <select id="admin-detain-prison" name="prison_structure_id" required>
                                    @foreach($adminToolPrisons as $adminToolPrison)
                                        <option value="{{ $adminToolPrison->id }}">{{ $adminToolPrison->name }} — {{ $adminToolPrison->location?->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-duration">{{ __('Продолжительность, минут') }}</label>
                                <input id="admin-detain-duration" name="duration_minutes" type="number" min="1" max="525600" value="60" required>
                                <label><input type="checkbox" name="indefinite" value="1" onchange="var d=document.getElementById('admin-detain-duration');d.disabled=this.checked;d.required=!this.checked;"> {{ __('Бессрочно') }}</label>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-fine-money">{{ __('Штраф за весь срок, монет') }}</label>
                                <input id="admin-detain-fine-money" name="fine_money" type="number" min="0" value="0">
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-fine-diamond">{{ __('Штраф за весь срок, бриллиантов') }}</label>
                                <input id="admin-detain-fine-diamond" name="fine_diamond" type="number" min="0" step="0.01" value="0">
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-detain-reason">{{ __('Причина наказания') }}</label>
                                <textarea id="admin-detain-reason" name="reason" maxlength="1000" required></textarea>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Поместить в Темницу') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-mute" class="admin-tools-form" style="display:none;" onsubmit="submitAdminMute(event)">
                            <div class="admin-tools-field">
                                <label for="admin-mute-user">{{ __('Игрок') }}</label>
                                <select id="admin-mute-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-scope">{{ __('Где запретить общение') }}</label>
                                <select id="admin-mute-scope" name="scope" required>
                                    <option value="chat">{{ __('Игровой чат') }}</option>
                                    <option value="forum">{{ __('Форум') }}</option>
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-duration">{{ __('Продолжительность, минут') }}</label>
                                <input id="admin-mute-duration" name="duration_minutes" type="number" min="1" max="525600" value="60" required>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-mute-reason">{{ __('Причина') }}</label>
                                <textarea id="admin-mute-reason" name="reason" maxlength="500"></textarea>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Наложить') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <form id="admin-tools-pardon" class="admin-tools-form" style="display:none;" onsubmit="submitAdminPardon(event)">
                            <div class="admin-tools-field">
                                <label for="admin-pardon-user">{{ __('Игрок') }}</label>
                                <select id="admin-pardon-user" name="user_id" required>
                                    <option value="" selected disabled>{{ __('— выберите игрока —') }}</option>
                                    @foreach($adminToolUsers as $adminToolUser)
                                        <option value="{{ $adminToolUser->id }}">{{ $adminToolUser->name }}@if($adminToolUser->id === auth()->id()) — {{ __('вы') }}@endif</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="admin-tools-field">
                                <label for="admin-pardon-kind">{{ __('Что снять') }}</label>
                                <select id="admin-pardon-kind" name="kind" required>
                                    <option value="detention">{{ __('Выпустить из Темницы') }}</option>
                                    <option value="chat">{{ __('Снять молчание в чате') }}</option>
                                    <option value="forum">{{ __('Снять молчание на форуме') }}</option>
                                </select>
                            </div>
                            <div class="admin-tools-actions">
                                <b class="butt1 pointer"><b><input value="{{ __('Снять') }}" type="submit"></b></b>
                                <b class="butt1 pointer"><b><input value="{{ __('Назад') }}" type="button" onclick="showAdminToolsPanel('menu')"></b></b>
                            </div>
                        </form>

                        <div id="admin-tools-message" class="admin-tools-message"></div>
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

    <script>
        const adminToolsSelfId = {{ auth()->id() }};

        function openAdminToolsModal() {
            showAdminToolsPanel('menu');
            document.getElementById('admin-tools-modal').style.display = 'block';
            document.getElementById('admin-tools-overlay').style.display = 'block';
        }

        function closeAdminToolsModal() {
            document.getElementById('admin-tools-modal').style.display = 'none';
            document.getElementById('admin-tools-overlay').style.display = 'none';
        }

        function showAdminToolsPanel(panel) {
            const isMenu = panel === 'menu';
            document.getElementById('admin-tools-menu').style.display = isMenu ? 'grid' : 'none';
            document.getElementById('admin-tools-teleport').style.display = panel === 'teleport' ? 'grid' : 'none';
            document.getElementById('admin-tools-mute').style.display = panel === 'mute' ? 'grid' : 'none';
            document.getElementById('admin-tools-detain').style.display = panel === 'detain' ? 'grid' : 'none';
            document.getElementById('admin-tools-pardon').style.display = panel === 'pardon' ? 'grid' : 'none';
            document.getElementById('admin-tools-title').textContent = panel === 'teleport'
                ? gameTranslate('Телепорт')
                : panel === 'mute' ? gameTranslate('Наложить молчание')
                    : panel === 'detain' ? gameTranslate('Поместить в Темницу')
                        : panel === 'pardon' ? gameTranslate('Снять наказание') : gameTranslate('Админ');
            const message = document.getElementById('admin-tools-message');
            message.style.display = 'none';
            message.classList.remove('is-error');
        }

        function showAdminToolsMessage(message, isError = false) {
            const node = document.getElementById('admin-tools-message');
            node.textContent = message;
            node.classList.toggle('is-error', isError);
            node.style.display = 'block';
        }

        async function submitAdminToolsForm(form, url) {
            const submit = form.querySelector('input[type="submit"]');
            submit.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(Object.fromEntries(new FormData(form))),
                });
                const data = await response.json();

                if (!response.ok) {
                    const validationMessage = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : data.message;
                    throw new Error(validationMessage || gameTranslate('Не удалось выполнить действие.'));
                }

                showAdminToolsMessage(data.message || gameTranslate('Действие выполнено.'));
                return data;
            } catch (error) {
                showAdminToolsMessage(error.message || gameTranslate('Не удалось выполнить действие.'), true);
                return null;
            } finally {
                submit.disabled = false;
            }
        }

        async function submitAdminTeleport(event) {
            event.preventDefault();
            const form = event.currentTarget;
            const targetUserId = Number(form.elements.user_id.value);
            const result = await submitAdminToolsForm(form, @json(route('admin.game_tools.teleport')));

            if (result && targetUserId === adminToolsSelfId) {
                setTimeout(() => toLocation(@json(route('location'))), 700);
            }
        }

        async function submitAdminMute(event) {
            event.preventDefault();
            await submitAdminToolsForm(event.currentTarget, @json(route('admin.game_tools.mute')));
        }

        async function submitAdminPardon(event) {
            event.preventDefault();
            await submitAdminToolsForm(event.currentTarget, @json(route('admin.game_tools.pardon')));
        }

        async function submitAdminDetain(event) {
            event.preventDefault();
            const form = event.currentTarget;
            const targetUserId = Number(form.elements.user_id.value);
            const result = await submitAdminToolsForm(form, @json(route('admin.game_tools.detain')));

            if (result && targetUserId === adminToolsSelfId) {
                setTimeout(() => toLocation(@json(route('location'))), 700);
            }
        }
    </script>
@endif

{{-- Модальное окно смены никнейма (сертификат «Новое имя», открывается из backpack-frame) --}}
<style>
    .rename-form {
        display: grid;
        gap: 8px;
        color: #2a1a0e;
        font-size: 11px;
    }
    .rename-field label {
        display: block;
        margin-bottom: 3px;
        color: #5b2d17;
        font-weight: bold;
    }
    .rename-field input {
        width: 100%;
        padding: 4px 6px;
        box-sizing: border-box;
        border: 1px solid #9d7a58;
        background: #f7ead0;
        color: #2a1a0e;
        font: 11px Tahoma, Arial, sans-serif;
    }
    .game-select {
        position: relative;
    }
    .game-select::after {
        content: '▾';
        position: absolute;
        top: 50%;
        right: 9px;
        color: #6c3116;
        font-size: 15px;
        line-height: 1;
        pointer-events: none;
        transform: translateY(-55%);
        text-shadow: 0 1px #ffe7b4;
    }
    .game-select select {
        appearance: none;
        width: 100%;
        min-height: 26px;
        padding: 5px 28px 5px 8px;
        border: 1px solid #86572f;
        border-radius: 2px;
        outline: none;
        background: linear-gradient(to bottom, #fff1c9 0%, #e5bd78 48%, #d29b55 100%);
        box-shadow: inset 0 1px rgba(255, 255, 255, .65), 0 1px 1px rgba(75, 34, 13, .35);
        color: #4b210e;
        font: bold 12px Tahoma, Arial, sans-serif;
        text-shadow: 0 1px rgba(255, 245, 205, .75);
        cursor: pointer;
    }
    .game-select select:hover,
    .game-select select:focus {
        border-color: #5e260e;
        background: linear-gradient(to bottom, #fff6d7 0%, #f0cc86 48%, #ddaa61 100%);
        box-shadow: inset 0 1px rgba(255, 255, 255, .8), 0 0 0 1px rgba(111, 48, 15, .2);
    }
    .game-select select option {
        background: #f7e3b6;
        color: #4b210e;
        font-weight: normal;
    }
    .rename-actions {
        display: flex;
        gap: 8px;
        justify-content: center;
        margin-top: 4px;
    }
    .rename-message {
        display: none;
        padding: 6px 8px;
        border: 1px solid #c8a56d;
        background: #f8e9bd;
        color: #5a3b20;
        text-align: center;
    }
    .rename-message.is-error {
        border-color: #a24a3c;
        background: #f4d2c7;
        color: #7d180d;
    }
</style>
<div id="rename-overlay" class="error_div" style="display:none;z-index:1024;" onclick="closeRenameModal()"></div>
<div id="rename-modal" style="display:none;position:fixed;z-index:1025;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:340px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новый никнейм') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeRenameModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="rename-form" class="rename-form" onsubmit="submitRenameModal(event)">
                        <div class="rename-field">
                            <label for="rename-new-name">{{ __('Введите новый никнейм') }}</label>
                            <input id="rename-new-name" name="new_name" type="text" minlength="3" maxlength="50" required>
                        </div>
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeRenameModal()"></b></b>
                        </div>
                    </form>
                    <div id="rename-message" class="rename-message"></div>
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
<script>
    var _renameItemId = null;

    function openRenameModal(itemId) {
        _renameItemId = itemId;
        document.getElementById('rename-new-name').value = '';
        var message = document.getElementById('rename-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('rename-overlay').style.display = 'block';
        document.getElementById('rename-modal').style.display = 'block';
    }

    function closeRenameModal() {
        document.getElementById('rename-overlay').style.display = 'none';
        document.getElementById('rename-modal').style.display = 'none';
    }

    async function submitRenameModal(event) {
        event.preventDefault();
        var itemId = _renameItemId;
        var newName = document.getElementById('rename-new-name').value.trim();
        var submit = event.currentTarget.querySelector('input[type="submit"]');
        var message = document.getElementById('rename-message');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_name: newName }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeRenameModal();
            openGameMessageModal({
                title: @json(__('Новый никнейм')),
                message: data.message || @json(__('Никнейм изменён.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>

{{-- Модальное окно смены расы (сертификат «Смена расы», открывается из backpack-frame) --}}
<div id="race-change-overlay" class="error_div" style="display:none;z-index:1026;" onclick="closeRaceChangeModal()"></div>
<div id="race-change-modal" style="display:none;position:fixed;z-index:1027;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:340px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новая раса') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeRaceChangeModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="race-change-form" class="rename-form" onsubmit="submitRaceChangeModal(event)">
                        <div class="rename-field">
                            <label for="race-change-select">{{ __('Выберите новую расу') }}</label>
                            <div class="game-select">
                                <select id="race-change-select" name="new_race_id" required>
                                    @foreach($races ?? [] as $race)
                                        <option value="{{ $race->id }}">{{ $race->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeRaceChangeModal()"></b></b>
                        </div>
                    </form>
                    <div id="race-change-message" class="rename-message"></div>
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
<script>
    var _raceChangeItemId = null;

    function openRaceChangeModal(itemId) {
        _raceChangeItemId = itemId;
        var message = document.getElementById('race-change-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('race-change-overlay').style.display = 'block';
        document.getElementById('race-change-modal').style.display = 'block';
    }

    function closeRaceChangeModal() {
        document.getElementById('race-change-overlay').style.display = 'none';
        document.getElementById('race-change-modal').style.display = 'none';
    }

    async function submitRaceChangeModal(event) {
        event.preventDefault();
        var itemId = _raceChangeItemId;
        var newRaceId = document.getElementById('race-change-select').value;
        var submit = event.currentTarget.querySelector('input[type="submit"]');
        var message = document.getElementById('race-change-message');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_race_id: newRaceId }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeRaceChangeModal();
            openGameMessageModal({
                title: @json(__('Новая раса')),
                message: data.message || @json(__('Раса изменена.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>

{{-- Модальное окно смены аватара (сертификат «Смена аватара», открывается из backpack-frame) --}}
<style>
    .avatar-slider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 4px 0;
    }
    .avatar-slider__arrow {
        flex: 0 0 auto;
        width: 32px;
        height: 32px;
        border: 1px solid #a66b2f;
        border-radius: 50%;
        background: rgba(255, 248, 225, .8);
        color: #593a24;
        font-size: 18px;
        font-weight: bold;
        line-height: 1;
        cursor: pointer;
    }
    .avatar-slider__arrow:hover {
        background: #fff0c9;
    }
    .avatar-slider__arrow:disabled {
        opacity: .4;
        cursor: default;
    }
    .avatar-slider__frame {
        flex: 0 0 auto;
        width: 200px;
        text-align: center;
    }
    .avatar-slider__frame img {
        display: block;
        width: 200px;
        height: 200px;
        object-fit: cover;
        border: 2px solid #a66b2f;
        background: rgba(255, 248, 225, .6);
    }
    .avatar-slider__counter {
        margin-top: 2px;
        text-align: center;
        color: #955c4a;
        font-size: 10px;
    }
    .avatar-change-empty {
        padding: 10px;
        text-align: center;
        color: #955c4a;
        font-style: italic;
    }
</style>
<div id="avatar-change-overlay" class="error_div" style="display:none;z-index:1028;" onclick="closeAvatarChangeModal()"></div>
<div id="avatar-change-modal" style="display:none;position:fixed;z-index:1029;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:460px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Новый аватар') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeAvatarChangeModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:10px 18px 5px;">
                    <form id="avatar-change-form" class="rename-form" onsubmit="submitAvatarChangeModal(event)">
                        @if(($myAvatars ?? collect())->isNotEmpty())
                            <div class="avatar-slider">
                                <button type="button" class="avatar-slider__arrow" onclick="avatarSliderStep(-1)">‹</button>
                                <div class="avatar-slider__frame">
                                    <img id="avatar-slider-image" src="" alt="">
                                </div>
                                <button type="button" class="avatar-slider__arrow" onclick="avatarSliderStep(1)">›</button>
                            </div>
                            <div id="avatar-slider-counter" class="avatar-slider__counter"></div>
                        @else
                            <div class="avatar-change-empty">{{ __('Для вашей расы и пола пока нет доступных аватаров.') }}</div>
                        @endif
                        <div class="rename-actions">
                            <b class="butt1 pointer"><b><input value="{{ __('Применить') }}" type="submit"></b></b>
                            <b class="butt1 pointer"><b><input value="{{ __('ui.cancel') }}" type="button" onclick="closeAvatarChangeModal()"></b></b>
                        </div>
                    </form>
                    <div id="avatar-change-message" class="rename-message"></div>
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
<script>
    var _avatarChangeItemId = null;
    var _avatarChangeList = @json($myAvatars->map(fn ($avatar) => ['id' => $avatar->id, 'url' => $avatar->image_url, 'name' => $avatar->name])->values());
    var _avatarChangeIndex = 0;

    function renderAvatarSlider() {
        var list = _avatarChangeList;
        if (!list.length) return;
        var item = list[_avatarChangeIndex];
        document.getElementById('avatar-slider-image').src = item.url;
        document.getElementById('avatar-slider-image').alt = item.name;
        document.getElementById('avatar-slider-counter').textContent = (_avatarChangeIndex + 1) + ' / ' + list.length;
    }

    function avatarSliderStep(delta) {
        var list = _avatarChangeList;
        if (!list.length) return;
        _avatarChangeIndex = (_avatarChangeIndex + delta + list.length) % list.length;
        renderAvatarSlider();
    }

    function openAvatarChangeModal(itemId) {
        _avatarChangeItemId = itemId;
        _avatarChangeIndex = 0;
        renderAvatarSlider();
        var message = document.getElementById('avatar-change-message');
        message.style.display = 'none';
        message.classList.remove('is-error');
        document.getElementById('avatar-change-overlay').style.display = 'block';
        document.getElementById('avatar-change-modal').style.display = 'block';
    }

    function closeAvatarChangeModal() {
        document.getElementById('avatar-change-overlay').style.display = 'none';
        document.getElementById('avatar-change-modal').style.display = 'none';
    }

    async function submitAvatarChangeModal(event) {
        event.preventDefault();
        var itemId = _avatarChangeItemId;
        var message = document.getElementById('avatar-change-message');

        if (!_avatarChangeList.length) {
            message.textContent = gameTranslate('Для вашей расы и пола пока нет доступных аватаров.');
            message.classList.add('is-error');
            message.style.display = 'block';
            return;
        }

        var submit = event.currentTarget.querySelector('input[type="submit"]');
        submit.disabled = true;

        try {
            var response = await fetch('/items/use/' + itemId, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ new_avatar_id: _avatarChangeList[_avatarChangeIndex].id }),
            });
            var data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || gameTranslate('Не удалось выполнить действие.'));
            }

            closeAvatarChangeModal();
            openGameMessageModal({
                title: @json(__('Новый аватар')),
                message: data.message || @json(__('Аватар изменён.')),
                actions: [{ label: @json(__('Ок')), onClick: function () { closeGameMessageModal(); location.reload(); } }],
            });
        } catch (error) {
            message.textContent = error.message || gameTranslate('Не удалось выполнить действие.');
            message.classList.add('is-error');
            message.style.display = 'block';
        } finally {
            submit.disabled = false;
        }
    }
</script>

{{-- Модальное окно распределения очков (открывается из character-frame) --}}
<div id="pts-overlay" class="error_div" style="display:none;z-index:1002;"></div>
<div id="pts-modal" data-mode="points" style="display:none;position:fixed;z-index:1003;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="pts-modal-title">{{ __('Распределение очков') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closePtsModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" id="pts-modal-content" style="padding:10px 18px 4px;">
                    <div id="pts-modal-points-content"></div>
                    <div id="pts-modal-map-monsters-content" style="display:none;max-height:min(480px,calc(100vh - 150px));overflow:auto;"></div>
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

{{-- Отдельное модальное окно взлома сундука --}}
<div id="lockpicking-overlay" class="error_div" style="display:none;z-index:1012;"></div>
<div id="lockpicking-modal" style="display:none;position:fixed;z-index:1013;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:500px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title">{{ __('Открытие сундука') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeLockpickingModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:8px 12px 3px;">
                    <iframe id="lockpicking-modal-frame" src="about:blank" title="{{ __('Открытие сундука') }}" style="display:block;width:100%;height:280px;border:0;"></iframe>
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

{{-- Модальное окно контейнера (футляр, лукошко): страница /items/container/{id}?modal=1 внутри iframe --}}
<div id="item-container-overlay" class="error_div" style="display:none;z-index:1014;" onclick="closeItemContainerModal()"></div>
<div id="item-container-modal" style="display:none;position:fixed;z-index:1015;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" id="item-container-modal-box" style="width:880px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="item-container-modal-title">{{ __('item-container.modal_title') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeItemContainerModal()"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:8px 12px 3px;">
                    <iframe id="item-container-modal-frame" src="about:blank" title="{{ __('item-container.modal_title') }}" style="display:block;width:100%;height:360px;border:0;"></iframe>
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

<script>
    const ptsModal = document.getElementById('pts-modal');
    const ptsMountPoint = document.getElementById('pts-modal-points-content');
    let ptsOpenVersion = 0;
    let unmountPtsForm;

    function resetPtsForm() {
        ptsOpenVersion++;
        unmountPtsForm?.();
        unmountPtsForm = undefined;
        ptsMountPoint.replaceChildren();
    }

    async function openPtsModal(data) {
        resetPtsForm();
        const version = ptsOpenVersion;
        ptsModal.dataset.mode = 'points';
        document.getElementById('pts-modal-title').textContent = gameTranslate('Распределение очков');
        ptsMountPoint.style.display = '';
        document.getElementById('pts-modal-map-monsters-content').style.display = 'none';

        ptsMountPoint.textContent = gameTranslate('Загрузка…');
        document.getElementById('pts-overlay').style.display = 'block';
        ptsModal.style.display = 'block';

        try {
            await import(@js(\Illuminate\Support\Facades\Vite::asset('resources/js/stat-points/app.js')));
            if (version !== ptsOpenVersion) return;

            unmountPtsForm = window.mountStatPoints(ptsMountPoint, data, {
                close: closePtsModal,
                saved: result => {
                    if (version === ptsOpenVersion) closePtsModal();
                    window.dispatchEvent(new Event('character-stat-points-saved'));
                    const message = gameTranslate(result.message);
                    const game = document.getElementById('game-frame')?.contentWindow;
                    const stats = result.character_stats;
                    if (stats) {
                        const { hp, mp } = stats;
                        sendToFrame('character-frame', {
                            hp: { current: hp.current, max: hp.max },
                            mp: { current: mp.current, max: mp.max },
                        }, window.location.origin);
                        if (game?.updateCharacterStats?.(stats, message)) return;
                    }
                    showErrorIframe(message);
                },
            });
        } catch {
            if (version === ptsOpenVersion) {
                ptsMountPoint.textContent = gameTranslate('Не удалось выполнить действие.');
            }
        }
    }

    function closePtsModal() {
        if (ptsModal.dataset.mode === 'map-monsters' || ptsModal.dataset.mode === 'map-resources') {
            closeMapCatalogModal();
            return;
        }

        resetPtsForm();
        document.getElementById('pts-overlay').style.display = 'none';
        document.getElementById('pts-modal').style.display   = 'none';
    }

    let _lockpickingContentHeight = 280;

    function lockpickingModalHeight(contentHeight) {
        const availableHeight = Math.max(180, window.innerHeight - 90);
        const minHeight = Math.min(280, availableHeight);
        const maxHeight = Math.min(650, availableHeight);

        return Math.max(minHeight, Math.min(Math.ceil(Number(contentHeight) || minHeight) + 2, maxHeight));
    }

    function openLockpickingModal(url) {
        const frame = document.getElementById('lockpicking-modal-frame');
        _lockpickingContentHeight = 280;
        frame.style.height = lockpickingModalHeight(_lockpickingContentHeight) + 'px';
        frame.src = url;
        document.getElementById('lockpicking-overlay').style.display = 'block';
        document.getElementById('lockpicking-modal').style.display = 'block';
        syncPlayerState();
    }

    /**
     * Красная пелена при низком HP поверх затемнения окна взлома: ловушки бьют по HP,
     * а пелена боя (на .game-layout) лежит под этим затемнением. Пороги — как в бою (25% / 15%).
     */
    function updateLockpickingHealthWarning(hp) {
        const overlay = document.getElementById('lockpicking-overlay');
        if (!overlay) return;
        const enabled = (window.gameSettings || {}).low_health_warning !== false;
        const isOpen = overlay.style.display === 'block';
        let level = null;
        if (enabled && isOpen && hp && hp.current > 0 && hp.max > 0) {
            const percent = hp.current * 100;
            level = percent <= hp.max * 15 ? 'critical' : (percent <= hp.max * 25 ? 'low' : null);
        }
        if (level) {
            overlay.setAttribute('data-health-warning', level);
        } else {
            overlay.removeAttribute('data-health-warning');
        }
    }

    function closeLockpickingModal() {
        document.getElementById('lockpicking-overlay').removeAttribute('data-health-warning');
        document.getElementById('lockpicking-overlay').style.display = 'none';
        document.getElementById('lockpicking-modal').style.display = 'none';
        document.getElementById('lockpicking-modal-frame').src = 'about:blank';
    }

    function resizeLockpickingModal(contentHeight) {
        _lockpickingContentHeight = Math.max(0, Number(contentHeight) || 0);
        document.getElementById('lockpicking-modal-frame').style.height = lockpickingModalHeight(_lockpickingContentHeight) + 'px';
    }

    window.addEventListener('resize', function () {
        const modal = document.getElementById('lockpicking-modal');
        if (modal?.style.display === 'block') {
            resizeLockpickingModal(_lockpickingContentHeight);
        }
    });

    function refreshGameFrameAfterLockpicking() {
        const gameFrame = document.getElementById('game-frame');
        if (gameFrame?.contentWindow) {
            if (gameFrame.contentDocument?.getElementById('bag-frame')
                || typeof gameFrame.contentWindow.refreshBackpackItems === 'function') {
                return refreshGameFrameAfterContainer();
            }
            const refresh = gameFrame.contentWindow.refreshLocationLoot;
            if (typeof refresh === 'function') {
                refresh();
                return;
            }
            gameFrame.contentWindow.location.reload();
        }
    }

    let _itemContainerContentHeight = 360;

    function itemContainerModalHeight(contentHeight) {
        const availableHeight = Math.max(200, window.innerHeight - 90);
        return Math.max(Math.min(240, availableHeight), Math.min(Math.ceil(Number(contentHeight) || 360) + 2, availableHeight));
    }

    function openItemContainerModal(url, title = @js(__('item-container.modal_title')), width = 880) {
        const frame = document.getElementById('item-container-modal-frame');
        document.getElementById('item-container-modal-box').style.width = width + 'px';
        document.getElementById('item-container-modal-title').textContent = title;
        frame.title = title;
        _itemContainerContentHeight = 360;
        frame.style.height = itemContainerModalHeight(_itemContainerContentHeight) + 'px';
        frame.src = url;
        document.getElementById('item-container-overlay').style.display = 'block';
        document.getElementById('item-container-modal').style.display = 'block';
    }

    function openComboCubeModal(url) {
        openItemContainerModal(url, @js(__('combo-cube.name')), 1100);
    }

    function closeItemContainerModal() {
        document.getElementById('item-container-overlay').style.display = 'none';
        document.getElementById('item-container-modal').style.display = 'none';
        document.getElementById('item-container-modal-frame').src = 'about:blank';
    }

    function resizeItemContainerModal(contentHeight) {
        _itemContainerContentHeight = Math.max(0, Number(contentHeight) || 0);
        document.getElementById('item-container-modal-frame').style.height = itemContainerModalHeight(_itemContainerContentHeight) + 'px';
    }

    // Рюкзак — это фрейм #bag-frame внутри фрейма игры (страница backpack::index).
    // После операции в контейнере обновляем его точечно; если не вышло — перезагружаем только сам рюкзак.
    async function refreshGameFrameAfterContainer() {
        const gameWindow = document.getElementById('game-frame')?.contentWindow;
        if (!gameWindow) return;
        let bagWindow = null;
        try {
            bagWindow = gameWindow.document.getElementById('bag-frame')?.contentWindow
                ?? (typeof gameWindow.refreshBackpackItems === 'function' ? gameWindow : null);
        } catch (error) {}
        if (!bagWindow) return;
        try {
            if (typeof bagWindow.refreshBackpackItems === 'function' && await bagWindow.refreshBackpackItems()) {
                return;
            }
        } catch (error) {}
        bagWindow.location.reload();
    }

    function openMapMonstersModal(data) {
        resetPtsForm();
        const title = document.getElementById('pts-modal-title');
        const pointsContent = document.getElementById('pts-modal-points-content');
        const monstersContent = document.getElementById('pts-modal-map-monsters-content');

        ptsModal.dataset.mode = 'map-monsters';
        title.textContent = gameTranslate('Монстры:') + ' ' + data.map;
        pointsContent.style.display = 'none';
        monstersContent.style.display = '';
        monstersContent.replaceChildren();

        if (data.error) {
            monstersContent.textContent = data.error;
        } else if (!Array.isArray(data.monsters)) {
            monstersContent.textContent = gameTranslate('Загрузка…');
        } else if (data.monsters.length === 0) {
            monstersContent.textContent = gameTranslate('На этой карте монстры не указаны.');
        } else {
            const list = document.createElement('ul');
            list.style.cssText = 'margin:0;padding:7px;list-style:none;';

            data.monsters.forEach(function (monster) {
                const item = document.createElement('li');
                item.style.cssText = 'display:flex;align-items:center;gap:7px;min-height:36px;padding:4px;border-bottom:1px solid rgba(166,115,69,.35);';

                if (monster.image) {
                    const image = document.createElement('img');
                    image.src = monster.image;
                    image.alt = '';
                    image.style.cssText = 'width:30px;height:30px;object-fit:contain;';
                    item.appendChild(image);
                }

                const name = document.createElement('span');
                name.textContent = monster.name;
                name.style.cssText = 'color:#48250f;font-weight:bold;';
                item.appendChild(name);

                const levels = document.createElement('span');
                levels.style.cssText = 'margin-left:4px;color:#89552e;';
                levels.append('(' + gameTranslate('ур.') + ' ');
                monster.levels.forEach(function (levelData, index) {
                    if (index > 0) levels.append(', ');

                    const level = document.createElement(levelData.info_url ? 'a' : 'span');
                    level.textContent = levelData.value;
                    if (levelData.info_url) {
                        level.href = levelData.info_url;
                        level.title = gameTranslate('Открыть информацию о монстре');
                        level.style.cssText = 'color:inherit;';
                        level.addEventListener('click', function (event) {
                            event.preventDefault();
                            window.open(this.href, '', 'width=730,height=650');
                        });
                    }
                    levels.appendChild(level);
                });
                levels.append(')');
                item.appendChild(levels);

                if (monster.is_boss) {
                    const boss = document.createElement('span');
                    boss.textContent = gameTranslate('БОСС');
                    boss.style.cssText = 'margin-left:5px;color:#8b2000;font-size:10px;font-weight:bold;';
                    item.appendChild(boss);
                }
                list.appendChild(item);
            });
            monstersContent.appendChild(list);
        }

        document.getElementById('pts-overlay').style.display = 'block';
        document.getElementById('pts-modal').style.display = 'block';
    }

    function closeMapMonstersModal() {
        closeMapCatalogModal();
    }

    function closeMapCatalogModal() {
        ptsModal.dataset.mode = 'points';
        document.getElementById('pts-overlay').style.display = 'none';
        document.getElementById('pts-modal').style.display = 'none';
        document.getElementById('pts-modal-title').textContent = gameTranslate('Распределение очков');
        document.getElementById('pts-modal-points-content').style.display = '';
        document.getElementById('pts-modal-map-monsters-content').style.display = 'none';
    }

    function openMapResourcesModal(data) {
        resetPtsForm();
        const title = document.getElementById('pts-modal-title');
        const pointsContent = document.getElementById('pts-modal-points-content');
        const resourcesContent = document.getElementById('pts-modal-map-monsters-content');

        ptsModal.dataset.mode = 'map-resources';
        title.textContent = gameTranslate('Ресурсы:') + ' ' + data.map;
        pointsContent.style.display = 'none';
        resourcesContent.style.display = '';
        resourcesContent.replaceChildren();

        if (data.error) {
            resourcesContent.textContent = data.error;
        } else if (!Array.isArray(data.resources)) {
            resourcesContent.textContent = gameTranslate('Загрузка…');
        } else if (data.resources.length === 0) {
            resourcesContent.textContent = gameTranslate('На этой карте добываемые ресурсы не настроены.');
        } else {
            const list = document.createElement('ul');
            list.style.cssText = 'margin:0;padding:7px;list-style:none;';

            data.resources.forEach(function (resource) {
                const item = document.createElement(resource.info_url ? 'a' : 'li');
                item.style.cssText = 'display:flex;align-items:center;gap:7px;min-height:36px;padding:4px;border-bottom:1px solid rgba(166,115,69,.35);color:inherit;text-decoration:none;';

                if (resource.info_url) {
                    item.href = resource.info_url;
                    item.title = gameTranslate('Открыть информацию о ресурсе');
                    item.style.cursor = 'pointer';
                    item.addEventListener('click', function (event) {
                        event.preventDefault();
                        window.open(this.href, '', 'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
                    });
                }

                if (resource.image) {
                    const image = document.createElement('img');
                    image.src = resource.image;
                    image.alt = '';
                    image.style.cssText = 'width:30px;height:30px;object-fit:contain;';
                    item.appendChild(image);
                }

                const details = document.createElement('span');
                details.style.cssText = 'display:flex;align-items:baseline;gap:6px;flex-wrap:wrap;';

                const name = document.createElement('span');
                name.textContent = resource.name;
                name.style.cssText = 'color:#48250f;font-weight:bold;';
                details.appendChild(name);

                const skill = document.createElement('span');
                skill.textContent = resource.skill_name + ' ' + resource.required_level + ' ' + gameTranslate('ур.');
                skill.style.cssText = 'color:#89552e;font-size:10px;';
                details.appendChild(skill);

                item.appendChild(details);
                list.appendChild(item);
            });

            resourcesContent.appendChild(list);
        }

        document.getElementById('pts-overlay').style.display = 'block';
        document.getElementById('pts-modal').style.display = 'block';
    }

    function gameMessageItemImage(url) {
        var image = typeof url === 'string' && url ? GameActionRequest.sameOriginUrl(url) : null;
        return image && /^\/(?:storage|img|main\/images)\//.test(image.pathname) ? image.href : null;
    }

    function renderGameMessageItems(items, tooltips) {
        var list = document.getElementById('game-message-items');
        if (!list.hidden) window.hideItemTooltip?.();
        list.replaceChildren();
        list.hidden = !Array.isArray(items) || items.length === 0;
        window.itemTooltip = tooltips || {};
        if (list.hidden) return;

        items.forEach(function (item) {
            var slot = document.createElement('li');
            slot.dataset.id = item.id;
            slot.tabIndex = 0;
            slot.setAttribute('aria-label', item.name + ' ×' + item.count);
            var image = document.createElement('img');
            image.alt = '';
            image.src = gameMessageItemImage(item.image) || '/img/bg/empty_slot.gif';
            slot.appendChild(image);
            if (item.count > 1) {
                var count = document.createElement('span');
                count.className = 'bpdig';
                count.textContent = item.count;
                slot.appendChild(count);
            }
            slot.addEventListener('mouseenter', function (event) {
                if (typeof showItemInfo === 'function') showItemInfo(slot, event, 2);
            });
            slot.addEventListener('focus', function () {
                if (typeof showItemInfo !== 'function' || slot.matches(':hover')) return;
                var rect = slot.getBoundingClientRect();
                showItemInfo(slot, { clientX: rect.right, clientY: rect.top }, 2);
            });
            slot.addEventListener('mouseleave', function () { window.hideItemTooltip?.(); });
            slot.addEventListener('blur', function () {
                if (!list.querySelector('li:hover')) window.hideItemTooltip?.();
            });
            list.appendChild(slot);
        });
    }

    function openGameMessageModal(data) {
        document.getElementById('game-message-title').textContent = data.title;
        document.getElementById('game-message-content').textContent = data.message;
        var itemFrame = document.getElementById('game-message-item');
        var itemImage = gameMessageItemImage(data.itemImage);
        itemFrame.hidden = !itemImage;
        var image = itemFrame.querySelector('img');
        if (itemFrame.hidden) image.removeAttribute('src');
        else image.src = itemImage;
        renderGameMessageItems(data.items, data.itemTooltips);
        setGameMessageModalActions(data.actions || [{ label: gameTranslate('Закрыть'), onClick: closeGameMessageModal }]);
        document.getElementById('game-message-overlay').style.display = 'block';
        document.getElementById('game-message-modal').style.display = 'block';

        // Фокус на первую кнопку: окно часто открывается кликом внутри фрейма
        // (лечение у фонтана), и без этого пробел уходил бы во фрейм.
        var firstButton = document.querySelector('#game-message-actions input[type="button"]');
        try { window.focus(); } catch (e) {}
        if (firstButton) firstButton.focus({ preventScroll: true });
    }

    function isGameMessageModalOpen() {
        return document.getElementById('game-message-modal').style.display === 'block';
    }

    /**
     * Клавиши для открытых окон (вызывается из GameShortcuts во всех фреймах игры):
     * Esc — закрыть; пробел / Enter — нажать кнопку окна в фокусе (или первую),
     * а окно сообщения (showErrorIframe: заточка, ошибки…) просто закрыть.
     * Возвращает true, если клавиша обработана.
     */
    function handleGameModalKey(event) {
        var key = event.key;
        if (key !== ' ' && key !== 'Escape' && key !== 'Enter') return false;

        var target = event.target;
        var tag = target && target.tagName;
        var typing = target && (target.isContentEditable || tag === 'TEXTAREA' || tag === 'SELECT'
            || (tag === 'INPUT' && !/^(button|submit|reset|checkbox|radio|image)$/i.test(target.type || '')));
        if (typing && key !== 'Escape') return false;

        if (isGameMessageModalOpen()) {
            if (event.repeat) return true;
            if (key === 'Escape') {
                closeGameMessageModal();
                return true;
            }
            var actions = document.getElementById('game-message-actions');
            var button = actions.contains(document.activeElement) && document.activeElement.type === 'button'
                ? document.activeElement
                : actions.querySelector('input[type="button"]');
            if (button) {
                button.click();
            } else {
                closeGameMessageModal();
            }
            return true;
        }

        var errorFrame = document.getElementById('error');
        if (errorFrame && errorFrame.style.display === 'block') {
            if (!event.repeat) hideErrorIframe();
            return true;
        }

        return false;
    }

    function openGameConfirmModal(data) {
        openGameMessageModal({
            title: data.title,
            message: data.message,
            actions: [
                { label: data.cancelLabel || gameTranslate('Отмена'), onClick: closeGameMessageModal },
                {
                    label: data.confirmLabel || gameTranslate('Ок'),
                    onClick: function () {
                        closeGameMessageModal();
                        data.onConfirm();
                    },
                },
            ],
        });
    }

    function setGameMessageModalActions(actions) {
        var container = document.getElementById('game-message-actions');
        container.innerHTML = '';

        actions.forEach(function (action, index) {
            var wrapper = document.createElement('b');
            wrapper.className = 'butt1 pointer';
            wrapper.style.margin = index ? '0 0 0 8px' : '0';
            var inner = document.createElement('b');
            var button = document.createElement('input');
            button.type = 'button';
            button.value = action.label;
            button.addEventListener('click', action.onClick);
            inner.appendChild(button);
            wrapper.appendChild(inner);
            container.appendChild(wrapper);
        });
    }

    function closeGameMessageModal() {
        renderGameMessageItems();
        document.getElementById('game-message-overlay').style.display = 'none';
        document.getElementById('game-message-modal').style.display = 'none';
    }

    @if(session('party_success') || session('party_error'))
        openGameMessageModal({
            title: @json(session('party_error') ? __('Ошибка группы') : __('Группа')),
            message: @json(session('party_success') ?? session('party_error')),
        });
    @endif

    @if(session('clan_success') || session('clan_error'))
        openGameMessageModal({
            title: @json(session('clan_error') ? __('Ошибка клана') : __('Клан')),
            message: @json(session('clan_success') ?? session('clan_error')),
        });
    @endif

    document.getElementById('pts-overlay').addEventListener('click', closePtsModal);
</script>

@if(session('message'))
    <script>
        document.addEventListener('DOMContentLoaded', () => showErrorIframe(@js(session('message'))));
    </script>
@endif
<script>
    // Данные браузера для истории входов: один раз за вкладку, после загрузки игры и в простое — игру не тормозит.
    (function () {
        const flag = 'login_client_info_sent';
        try { if (sessionStorage.getItem(flag)) return; } catch (e) {}

        function collect() {
            const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection || {};
            const mode = ['standalone', 'fullscreen', 'minimal-ui'].find(m => window.matchMedia('(display-mode: ' + m + ')').matches) || 'browser';
            const data = {
                timezone: (Intl.DateTimeFormat().resolvedOptions() || {}).timeZone || null,
                language: navigator.language || null,
                languages: (navigator.languages || []).slice(0, 5).join(',') || null,
                screen_width: window.screen && screen.width || null,
                screen_height: window.screen && screen.height || null,
                viewport_width: window.innerWidth || null,
                viewport_height: window.innerHeight || null,
                pixel_ratio: window.devicePixelRatio || null,
                touch_points: navigator.maxTouchPoints || 0,
                color_scheme: window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light',
                display_mode: mode,
                connection_type: connection.effectiveType || null,
                connection_kind: connection.type || null,
                downlink: typeof connection.downlink === 'number' ? connection.downlink : null,
                rtt: typeof connection.rtt === 'number' ? connection.rtt : null,
                save_data: typeof connection.saveData === 'boolean' ? connection.saveData : null,
                device_memory: navigator.deviceMemory || null,
                cpu_cores: navigator.hardwareConcurrency || null,
            };
            Object.keys(data).forEach(function (key) { if (data[key] === null) delete data[key]; });

            return data;
        }

        function send() {
            try { sessionStorage.setItem(flag, '1'); } catch (e) {}
            fetch(@json(route('auth.session.client-info', [], false)), {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify(collect()),
            }).catch(function () {});
        }

        window.addEventListener('load', function () {
            if ('requestIdleCallback' in window) {
                requestIdleCallback(send, { timeout: 5000 });
            } else {
                setTimeout(send, 3000);
            }
        });
    })();
</script>
@if ($gameSettings['character_tutorial_pending'] ?? false)
    @include('interface::partials.character-tutorial')
@endif
</body>
</html>
