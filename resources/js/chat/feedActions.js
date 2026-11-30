// Глобальные функции ленты: их вызывают inline-обработчики в HTML сообщений с сервера
// (lang/*/chat.php, MessageRenderer) и player_menu.js — имена менять нельзя.
const t = (key) => (typeof window.gameTranslate === 'function' ? window.gameTranslate(key) : key);

function postToInput(message) {
    try {
        window.parent.document.getElementById('bottom-frame')?.contentWindow?.postMessage(message, window.location.origin);
    } catch { /* лента открыта без оболочки чата */ }
}

function topWindow() {
    try { return window.top; } catch { return null; }
}

function showModal(title, message) {
    try { topWindow()?.openGameMessageModal?.({ title, message }); } catch { /* нет главного окна */ }
}

async function postInviteAction(link) {
    const response = await fetch(link.href, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.message || t('Не удалось обработать приглашение.'));
    return data;
}

function inviteHandler(title, onSuccess) {
    return (link) => {
        if (!link || link.dataset.pending === '1') return false;
        link.dataset.pending = '1';
        postInviteAction(link)
            .then((data) => {
                try { topWindow()?.refreshChatChannels?.(); } catch { /* нет главного окна */ }
                onSuccess(data, title());
            })
            .catch((error) => {
                link.dataset.pending = '0';
                showModal(title(), error.message);
            });
        return false;
    };
}

export function installFeedActions({ userInfoBase }) {
    Object.assign(window, {
        chatOpenUserInfo(userId) {
            window.open(userInfoBase + Number(userId), '', 'width=930,height=800,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
            return false;
        },
        chatOpenClanInfo(url) {
            window.open(url, '', 'width=730,height=700,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
            return false;
        },
        // Клик по нику → to[NAME] в поле ввода.
        chatPlayerClick(userId, name) {
            postToInput({ type: 'insertName', name });
        },
        // Клик по времени приватного сообщения → prv[NAME].
        replyToUser(name) {
            postToInput({ type: 'insertPrivate', name });
        },
        handlePartyInviteAction: inviteHandler(() => t('Группа'), (data, title) => showModal(title, data.message)),
        handleClanInviteAction: inviteHandler(() => t('Клан'), (data, title) => showModal(title, data.message)),
        handlePlayerTradeInviteAction: inviteHandler(() => t('Торговля'), (data, title) => {
            const top = topWindow();
            if (data.url && top?.toLocation) {
                top.toggleMap(false);
                top.toLocation(data.url, true);
            } else {
                showModal(title, data.message);
            }
        }),
    });
}
