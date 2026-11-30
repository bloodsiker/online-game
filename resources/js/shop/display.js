export const t = (key, params) => window.gameTranslate(key, params);

export function money(value) {
    return String(value ?? 0).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

export function itemTooltip(event, visible) {
    if (visible && typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, 2);
    else if (!visible) window.hideItemTooltip?.();
}
