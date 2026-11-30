export async function studyRequest(url, fallback, payload) {
    const response = await window.GameActionRequest.request(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: payload ? JSON.stringify(payload) : undefined,
        cache: 'no-store',
        refreshWhenIdle: true,
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        const firstError = data?.errors && Object.values(data.errors).flat()[0];
        throw new Error(firstError || data?.message || fallback);
    }
    return data;
}
