export function mapSharing(page, host = window) {
    function chatInput() {
        try {
            return host.top.document.getElementById('chat-frame')?.contentDocument
                ?.getElementById('bottom-frame')?.contentWindow;
        } catch { return null; }
    }
    function enabled() {
        try {
            return page.viewerId > 0 && host.top !== host && host.frameElement?.id === 'map-frame'
                && Boolean(page.publicMapUrl);
        } catch { return false; }
    }
    function link(id) {
        if (!enabled() || !Number.isSafeInteger(Number(id)) || Number(id) < 1) return null;
        const url = new URL(page.publicMapUrl, host.location.href);
        if (url.origin !== host.location.origin || !/^\/map\/[a-z0-9_-]+$/i.test(url.pathname)) return null;
        url.searchParams.set('highlight_location', String(id));
        return url.href;
    }
    async function share(url) {
        if (!enabled()) return;
        const destination = new URL(url, host.location.href);
        const id = destination.searchParams.get('highlight_location');
        if (link(id) !== destination.href) return;
        const input = chatInput();
        if (typeof input?.chatShareMapUrl !== 'function') {
            host.top.systemInfo?.(page.labels?.chatUnavailable || 'Чат ещё загружается. Попробуйте ещё раз.');
            return;
        }
        if (await input.chatShareMapUrl(destination.href)) host.top.closeMapFullscreen?.();
    }
    return { link, share };
}
