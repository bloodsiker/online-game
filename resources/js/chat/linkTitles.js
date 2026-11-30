// Подставляет заголовок страницы вместо голого URL у ссылок на внутренние страницы (бой, вещь, игрок, клан, NPC).
const requests = new Map();
const titlePaths = /^\/(?:fight\/log|item\/info(?:\/s)?|info\/(?:u|m(?:\/catalog)?)|clan-info)\/\d+$/;
const npcTitlePath = /^\/info\/npc\/[a-f0-9-]{36}$/i;

function fetchTitle(key) {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 3000);

    return fetch(key, { credentials: 'omit', redirect: 'error', headers: { Accept: 'text/html' }, signal: controller.signal })
        .then((response) => {
            if (!response.ok || new URL(response.url).origin !== window.location.origin
                || !(response.headers.get('content-type') || '').includes('text/html')) return '';
            return response.text();
        })
        .then((html) => {
            const title = html && html.match(/<title(?:\s[^>]*)?>[\s\S]*?<\/title>/i);
            if (!title) return '';
            const page = new DOMParser().parseFromString(title[0], 'text/html');
            return (page.querySelector('title')?.textContent || '').trim();
        })
        .catch(() => '')
        .finally(() => window.clearTimeout(timeout));
}

export function hydrateLinkTitles(root) {
    root.querySelectorAll('a[data-chat-page-title]').forEach((link) => {
        let url;
        try { url = new URL(link.href, window.location.href); } catch { return; }
        if (url.origin !== window.location.origin
            || !(titlePaths.test(url.pathname) || npcTitlePath.test(url.pathname))) return;

        const key = url.origin + url.pathname;
        if (!requests.has(key)) {
            if (requests.size >= 100) requests.delete(requests.keys().next().value);
            requests.set(key, fetchTitle(key));
        }
        requests.get(key).then((title) => {
            if (title && link.isConnected) link.textContent = title;
        });
    });
}
