import { t } from '../shop/display.js';

export function formPayload(event) {
    return new FormData(event.currentTarget);
}

export function confirmClanAction(message, onConfirm, title = t('Действие')) {
    if (typeof window.top.openGameConfirmModal === 'function') {
        window.top.openGameConfirmModal({ title, message, onConfirm });
    } else if (window.confirm(message)) {
        onConfirm();
    }
}

export function openInfo(event, width = 730, height = 800) {
    if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', `width=${width},height=${height},resizable=yes,scrollbars=yes,noopener`);
}

export function privateMessage(name) {
    const chat = window.top.document.getElementById('chat-frame');
    chat?.contentDocument?.getElementById('bottom-frame')?.contentWindow?.postMessage(
        { type: 'insertPrivate', name }, window.location.origin,
    );
}
