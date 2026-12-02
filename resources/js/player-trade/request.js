export async function tradeRequest(url, method = 'GET', payload) {
    const options = { method, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', credentials: 'same-origin', redirect: 'error' };
    if (payload !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(payload);
    }
    const response = method === 'GET' ? await fetch(url, options) : await window.GameActionRequest.request(url, { ...options, refreshWhenIdle: true });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        throw new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || window.gameTranslate('Не удалось выполнить действие.'));
    }
    return data;
}
