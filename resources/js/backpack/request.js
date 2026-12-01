export const translate = key => window.gameTranslate?.(key) ?? key;

export function showTooltip(event) {
    if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, 2);
}

export function hideTooltip() {
    window.hideItemTooltip?.();
}

export function showError(message) {
    if (window.top.showErrorIframe) window.top.showErrorIframe(message);
    else window.alert(message);
}

export async function readBackpackPage(url, signal) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        signal,
    });
    if (!response.ok) {
        if (response.status === 401) window.gameSessionGuard?.check();
        throw new Error(translate('Ошибка'));
    }
    return response.json();
}

export async function postItemAction(url, payload) {
    const response = await window.GameActionRequest.request(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(payload ?? {}),
        refreshWhenIdle: true,
    });
    const data = await response.json().catch(() => null);
    if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
    if (!response.ok || !data || data.ok === false || (data.status && data.status !== 'success')) {
        const firstError = data?.errors && Object.values(data.errors).flat()[0];
        throw new Error(firstError || data?.message || translate('Ошибка'));
    }
    return data;
}

export async function changeEquipment(url, onChanged) {
    const result = await postItemAction(url);
    if (result.hotbar_refresh) window.top.refreshHotbar?.();
    await onChanged();
}
