export async function chestRequest(url, payload) {
    const response = await window.GameActionRequest.request(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: payload === undefined ? undefined : JSON.stringify(payload),
        cache: 'no-store',
        refreshWhenIdle: true,
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data || data.ok === false) {
        const error = new Error(data?.message || '');
        error.status = response.status;
        error.data = data;
        throw error;
    }

    return data;
}

export function updateChestBalance(money) {
    if (typeof money !== 'number') return;
    window.top.sendToFrame?.('character-frame', { money }, window.location.origin);
}
