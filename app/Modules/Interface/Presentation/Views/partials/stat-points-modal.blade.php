{{-- Окно распределения очков характеристик (открывается из character-frame). --}}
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
