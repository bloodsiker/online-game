// Оболочка игры: панель смайлов, выход/полноэкранный режим, горячие клавиши и переходы игрового фрейма (toLocation).
// Обычный (не модульный) скрипт: функции глобальные — их зовут onclick-атрибуты, фреймы (parent.toLocation) и другие скрипты.
// Серверные значения — в window.gameShellConfig (interface::index).
/* global gameShellConfig */
var smilesCurrentPage = 0;
var smilesPagesTotal = gameShellConfig.smilesPagesTotal;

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
        ? gameShellConfig.images.smilesPrevActive
        : gameShellConfig.images.smilesPrevInactive;
    document.getElementById('smiles-next').src = n < smilesPagesTotal - 1
        ? gameShellConfig.images.smilesNextActive
        : gameShellConfig.images.smilesNextInactive;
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

function showLogoutConfirm() {
    document.getElementById('logout_confirm_overlay').style.display = 'block';
    document.getElementById('logout_confirm').style.display = 'block';
}

function hideLogoutConfirm() {
    document.getElementById('logout_confirm_overlay').style.display = 'none';
    document.getElementById('logout_confirm').style.display = 'none';
}

function confirmLogout() {
    GameActionRequest.submit(gameShellConfig.routes.logout);
}

function confirmDungeonExit(form, message, title) {
    openGameMessageModal({
        title: title || gameShellConfig.text.dungeonExitTitle,
        message: message,
        actions: [
            { label: gameShellConfig.text.exit, onClick: function () {
                closeGameMessageModal();
                if (form.isConnected) HTMLFormElement.prototype.submit.call(form);
            } },
            { label: gameShellConfig.text.cancel, onClick: closeGameMessageModal },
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
        ? gameShellConfig.images.fullscreenExit
        : gameShellConfig.images.fullscreenEnter;
});

GameShortcuts.init({
    frameId: 'game-frame',
    hotkeys: (window.gameSettings || {}).hotkeys,
    magicHotkeys: (window.gameSettings || {}).magic_hotkeys,
    handleModalKey: function (event) { return handleGameModalKey(event); },
    routes: gameShellConfig.shortcutRoutes,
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
        toLocation(gameShellConfig.routes.maps);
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
