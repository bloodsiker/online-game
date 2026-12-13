// Подставляет заголовок вместо URL у ссылок на поддерживаемые страницы игры.
const requests = new Map();
const titlePaths = /^\/(?:fight\/log|item\/info(?:\/s)?|info\/(?:u|m(?:\/catalog)?)|clan-info)\/\d+$/;
const npcTitlePath = /^\/info\/npc\/[a-f0-9-]{36}$/i;
const mapTitlePath = /^\/map\/[a-z0-9_-]+$/i;
const libraryTitlePath = /^\/(?:ru|uk)\/library(?:\/[a-z0-9_-]+\/[a-z0-9_-]+)?$/i;
let internalLinkHosts = new Set();

export function configureInternalLinks(hosts = []) {
    internalLinkHosts = new Set(hosts.map(host => host.toLowerCase()));
}

function localTitleUrl(url) {
    if (!(mapTitlePath.test(url.pathname) || libraryTitlePath.test(url.pathname))
        || !['https:', 'http:'].includes(url.protocol)) return null;
    if (url.origin !== window.location.origin && !internalLinkHosts.has(url.hostname.toLowerCase())) return null;
    return new URL(url.pathname + url.search + url.hash, window.location.origin);
}

function fetchTitle(key) {
    const { pathname } = new URL(key);
    const isMap = mapTitlePath.test(pathname);
    const headers = { Accept: isMap ? 'application/json' : 'text/html' };
    if (libraryTitlePath.test(pathname)) headers['X-Chat-Link-Preview'] = '1';
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 3000);

    return fetch(key, { credentials: 'omit', redirect: 'error', headers, signal: controller.signal })
        .then((response) => {
            if (!response.ok || new URL(response.url).origin !== window.location.origin) return '';
            if (isMap) return response.json().then(data => typeof data.title === 'string' ? data.title.trim() : typeof data.name === 'string' ? data.name.trim() : '');
            if (!(response.headers.get('content-type') || '').includes('text/html')) return '';
            return response.text();
        })
        .then((html) => {
            if (isMap) return html;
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
        url = localTitleUrl(url) || url;
        if (url.origin !== window.location.origin
            || !(titlePaths.test(url.pathname) || npcTitlePath.test(url.pathname)
                || mapTitlePath.test(url.pathname) || libraryTitlePath.test(url.pathname))) return;

        const titleUrl = new URL(url.origin + url.pathname);
        if (mapTitlePath.test(url.pathname)) {
            const locationId = url.searchParams.get('highlight_location') || url.hash.slice(1);
            if (/^[1-9]\d*$/.test(locationId)) titleUrl.searchParams.set('highlight_location', locationId);
        }
        const key = titleUrl.href;
        if (!requests.has(key)) {
            if (requests.size >= 100) requests.delete(requests.keys().next().value);
            requests.set(key, fetchTitle(key));
        }
        requests.get(key).then((title) => {
            if (title && link.isConnected) link.textContent = title;
        });
    });
}
