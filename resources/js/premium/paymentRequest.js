export async function paymentRequest(url, body, fallback) {
    // The request helper sends the current CSRF header after refreshing the session.
    body.delete('_token');
    const response = await window.GameActionRequest.request(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body,
        refreshWhenIdle: true,
    });
    if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        throw new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || fallback);
    }
    return data;
}
