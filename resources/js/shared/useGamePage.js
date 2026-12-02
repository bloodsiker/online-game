import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';

// Never replay a mutation after an ambiguous network failure: only refresh its state.
export function useGamePage(initialPage, { valid, applied = () => {}, result: onResult = () => {}, fallback }) {
    const page = shallowRef(initialPage);
    const busy = ref(false);
    const stale = ref(false);
    const message = ref('');
    const failed = ref(false);
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    let currentUrl = window.location.href;
    let pending;

    function notice(value, error = false) {
        message.value = value || '';
        failed.value = error;
    }

    async function json(response) {
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
            const error = new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || fallback);
            error.status = response.status;
            throw error;
        }
        return data;
    }

    function apply(next) {
        if (!valid(next)) throw new Error(fallback);
        window.hideItemTooltip?.();
        page.value = next;
        if (next.tooltips) window.itemTooltip = next.tooltips;
        applied(next);
        stale.value = false;
    }

    async function read(url = currentUrl) {
        apply(await json(await fetch(url, { headers, cache: 'no-store', credentials: 'same-origin', redirect: 'error' })));
    }

    async function run(operation) {
        busy.value = true;
        try { await operation(); } catch (error) { notice(error.message || fallback, true); }
        finally {
            busy.value = false;
            if (pending) {
                const { url, push } = pending;
                pending = undefined;
                navigate(url, push);
            }
        }
    }

    function navigate(url, push = true) {
        const target = window.GameActionRequest.sameOriginUrl(url);
        if (!target) return;
        if (busy.value) { pending = { url: target.href, push }; return; }
        run(async () => {
            try { await read(target.href); }
            catch (error) {
                if (!push) window.history.replaceState(null, '', currentUrl);
                throw error;
            }
            currentUrl = target.href;
            if (push && currentUrl !== window.location.href) window.history.pushState(null, '', currentUrl);
            notice('');
        });
    }

    function follow(event, url) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        navigate(url);
    }

    function mutate(url, body) {
        if (busy.value || stale.value) return;
        return run(async () => {
            stale.value = true;
            try {
                const data = await json(await window.GameActionRequest.request(url, {
                    method: 'POST', body, headers, refreshWhenIdle: true,
                }));
                await onResult(data);
                const nextUrl = data.nextUrl && window.GameActionRequest.sameOriginUrl(data.nextUrl);
                if (data.page) apply(data.page);
                else await read(nextUrl?.href || currentUrl);
                if (nextUrl && nextUrl.href !== currentUrl) {
                    currentUrl = nextUrl.href;
                    window.history.pushState(null, '', currentUrl);
                }
                notice(data.message, data.success === false);
            } catch (error) {
                if (error.status === 422 || error.status === 419) stale.value = false;
                else try { await read(); } catch { /* Keep actions blocked until state is refreshed. */ }
                throw error;
            }
        });
    }

    const popState = () => navigate(window.location.href, false);
    onMounted(() => { window.addEventListener('popstate', popState); apply(initialPage); });
    onBeforeUnmount(() => { window.removeEventListener('popstate', popState); window.hideItemTooltip?.(); });

    return { page, busy, stale, message, failed, notice, follow, navigate, mutate, refresh: () => navigate(currentUrl, false) };
}
