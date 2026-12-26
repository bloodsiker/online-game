{{-- Панель быстрых слотов над игровым фреймом (если включена в настройках). --}}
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
