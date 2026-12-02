import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';

export function useClanStructure(initialPage) {
    const page = shallowRef(initialPage);
    const busy = ref(false);
    const stale = ref(false);
    const message = ref('');
    const failed = ref(false);
    let currentUrl = window.location.href;
    let pendingHistory = false;
    const headers = { Accept:'application/json', 'X-Requested-With':'XMLHttpRequest' };
    const fallback = 'Не удалось выполнить действие. Попробуйте ещё раз.';
    function notice(text, error = false) {
        message.value = text || '';
        failed.value = error;
        if (text && (page.value.kind === 'treasury' || page.value.kind === 'boss' && error) && typeof window.parent.showErrorIframe === 'function') {
            window.parent.showErrorIframe(text);
            message.value = '';
        }
    }
    function url(value) {
        const target = typeof value === 'string' && window.GameActionRequest.sameOriginUrl(value);
        if (!target) throw new Error(fallback);
        return target;
    }
    async function json(response) {
        const data = await response.json().catch(() => null);
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        if (!response.ok || !data) {
            const error = new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || fallback);
            error.status = response.status;
            throw error;
        }
        return data;
    }
    function apply(data) {
        if (data.kind !== initialPage.kind) throw new Error(fallback);
        window.hideItemTooltip?.();
        if (data.tooltips) window.itemTooltip = data.tooltips;
        page.value = data;
        stale.value = false;
        if (data.wallet) window.parent.sendToFrame?.('character-frame', data.wallet, window.location.origin);
        notice(data.message, data.failed);
    }
    async function read(target, push = false) {
        const data = await json(await fetch(target, { headers, credentials:'same-origin', cache:'no-store', redirect:'error' }));
        if (data.nextUrl) { window.location.assign(url(data.nextUrl).href); return; }
        apply(data);
        currentUrl = target;
        if (push && target !== window.location.href) window.history.pushState(null,'',target);
    }
    async function run(operation) {
        if (busy.value) return;
        busy.value = true;
        try { await operation(); }
        catch (error) { notice(error.message || fallback, true); }
        finally {
            busy.value = false;
            if (pendingHistory) { pendingHistory = false; navigate(window.location.href, false); }
        }
    }
    function navigate(target, push = true) {
        if (busy.value) { if (!push) pendingHistory = true; return; }
        return run(async () => {
            try { await read(url(target).href, push); }
            catch (error) { if (!push) window.history.replaceState(null,'',currentUrl); throw error; }
        });
    }
    function follow(event, target) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        navigate(target);
    }
    function submit(event) {
        const form = event.target;
        if (busy.value) return;
        if (stale.value) return navigate(currentUrl, false);
        const body = new FormData(form);
        body.delete('_token');
        return run(async () => {
            stale.value = true;
            try {
                const data = await json(await window.GameActionRequest.request(form.getAttribute('action'), { method:'POST', headers, body, refreshWhenIdle:true }));
                const next = url(data.nextUrl);
                if (next.pathname !== new URL(currentUrl).pathname) { window.location.assign(next.href); return; }
                await read(currentUrl);
                form.reset();
            } catch (error) {
                if ([401,419,422].includes(error.status)) stale.value = false;
                else try { await read(currentUrl); } catch { /* Refresh is required before another mutation. */ }
                throw error;
            }
        });
    }
    const restoreHistory = () => navigate(window.location.href, false);
    onMounted(() => { apply(initialPage); window.addEventListener('popstate', restoreHistory); });
    onBeforeUnmount(() => { window.removeEventListener('popstate', restoreHistory); window.hideItemTooltip?.(); });
    return { page, busy, stale, message, failed, submit, follow, refresh:() => navigate(currentUrl,false) };
}
