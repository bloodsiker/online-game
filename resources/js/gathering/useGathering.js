import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import { t } from '../shop/display.js';

export function useGathering(page) {
    const nodes = shallowRef(page.nodes || []);
    const professions = shallowRef(page.professions || []);
    const attempt = shallowRef(page.activeAttempt);
    const selectedId = ref(page.activeAttempt?.nodeId ?? null);
    const selected = computed(() => nodes.value.find(node => Number(node.id) === Number(selectedId.value)));
    const enabled = ref(page.enabled);
    const emptyMessage = ref(page.message);
    const lastResult = ref('');
    const inventory = reactive({});
    const busy = ref(false);
    const stale = ref(false);
    const modalVisible = ref(Boolean(page.activeAttempt));
    const modalError = ref('');
    const progress = ref(0);
    const notice = reactive({ text: '', type: '' });
    const field = ref(null);
    const pan = shallowRef(null);
    const tooltip = ref(null);
    const tooltipId = ref(null);
    const tipNode = computed(() => nodes.value.find(node => node.id === tooltipId.value));
    const tipPosition = reactive({ left: '0px', top: '0px' });
    let serverOffset = Date.parse(page.serverTime) - Date.now();
    let attemptOffset = serverOffset;
    let frame, noticeTimer, pendingRefresh, refreshAgain = false, revision = 0, disposed = false;
    let blockedCompletion = null;
    let connection, channel;
    const channelName = `gathering.map.${page.mapId}`;
    const attemptKey = value => value ? `${value.nodeId}-${value.startedAt}` : null;

    function warn(text, type = 'is-error') {
        clearTimeout(noticeTimer);
        Object.assign(notice, { text, type });
        noticeTimer = setTimeout(() => { notice.text = ''; }, 4200);
    }
    async function request(url, method = 'GET') {
        const response = await window.GameActionRequest.request(url, {
            method, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
            throw new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || t('Не удалось выполнить добычу.'));
        }
        return data;
    }
    function apply(data) {
        const offset = Date.parse(data.serverTime) - Date.now();
        if (Number.isFinite(offset)) serverOffset = offset;
        nodes.value = data.nodes || [];
        professions.value = data.professions || [];
        if (attemptKey(data.activeAttempt) !== attemptKey(attempt.value)) {
            blockedCompletion = null;
            attemptOffset = serverOffset;
            progress.value = 0;
        }
        attempt.value = data.activeAttempt || null;
        enabled.value = data.enabled;
        emptyMessage.value = data.message;
        if (attempt.value) {
            selectedId.value = Number(attempt.value.nodeId);
            modalVisible.value = true;
        } else {
            if (!selected.value) selectedId.value = null;
            if (!modalError.value) modalVisible.value = false;
        }
        stale.value = false;
    }
    async function refresh() {
        if (disposed) return;
        if (busy.value || pendingRefresh) { refreshAgain = true; return pendingRefresh; }
        const version = revision;
        pendingRefresh = request(page.stateUrl).then(data => {
            if (!disposed && !busy.value && version === revision) apply(data);
            else if (!disposed) refreshAgain = true;
        }).catch(error => {
            if (disposed || version !== revision) return;
            stale.value = true;
            warn(error.message || t('Не удалось обновить общее поле карты.'));
        }).finally(() => {
            pendingRefresh = null;
            if (refreshAgain && !busy.value && !disposed) { refreshAgain = false; refresh(); }
        });
        return pendingRefresh;
    }
    function showError(error) {
        modalError.value = error.message || t('Не удалось выполнить добычу.');
        lastResult.value = modalError.value;
        modalVisible.value = true;
        warn(modalError.value);
    }
    function addReward(item) {
        inventory[item.shareItemId] = { ...item, count: (inventory[item.shareItemId]?.count || 0) + item.count };
    }
    function select(id) { selectedId.value = id; lastResult.value = ''; }
    async function start(id) {
        if (busy.value || disposed) return;
        if (stale.value) { await refresh(); if (stale.value) return; }
        if (attempt.value) { warn(t('Сначала завершите текущую добычу.'), 'is-warn'); return; }
        if (!nodes.value.some(node => Number(node.id) === Number(id))) return;
        select(id);
        tooltipId.value = null;
        modalVisible.value = true;
        modalError.value = '';
        progress.value = 0;
        busy.value = true;
        revision++;
        try {
            const data = await request(page.startUrl.replace('__NODE__', String(id)), 'POST');
            if (data.ok === false) throw new Error(data.message);
            attemptOffset = serverOffset;
            attempt.value = data.attempt;
            if (disposed) cancelOnExit();
        } catch (error) { if (!disposed) showError(error); }
        finally { busy.value = false; if (!disposed) refresh(); }
    }
    async function complete() {
        if (busy.value || disposed || !attempt.value) return;
        busy.value = true;
        revision++;
        const completing = attemptKey(attempt.value);
        try {
            const data = await request(page.completeUrl, 'POST');
            if (data.ok === false) throw new Error(data.message);
            attempt.value = null;
            modalVisible.value = false;
            modalError.value = '';
            lastResult.value = '';
            if (data.reward) addReward(data.reward);
            (data.bonusRewards || []).forEach(addReward);
            try { window.top.GameAudio?.event('gathering'); } catch { /* Rewards already arrived successfully. */ }
        } catch (error) {
            blockedCompletion = completing;
            if (!disposed) showError(error);
        } finally { busy.value = false; if (!disposed) refresh(); }
    }
    async function cancel() {
        if (busy.value) return;
        if (!attempt.value) { modalVisible.value = false; modalError.value = ''; return; }
        busy.value = true;
        revision++;
        try {
            const data = await request(page.cancelUrl, 'POST');
            if (data.ok === false) throw new Error(data.message);
            attempt.value = null;
            modalError.value = '';
            modalVisible.value = false;
        } catch (error) { showError(error); }
        finally { busy.value = false; if (!disposed) refresh(); }
    }
    function tick() {
        if (disposed) return;
        if (attempt.value) {
            const from = Date.parse(attempt.value.startedAt), to = Date.parse(attempt.value.completesAt);
            progress.value = Math.max(progress.value, Math.min(100, (Date.now() + attemptOffset - from) / Math.max(1, to - from) * 100));
            if (progress.value >= 100 && !busy.value && !stale.value && blockedCompletion !== attemptKey(attempt.value)) complete();
        }
        frame = requestAnimationFrame(tick);
    }
    function startPan(event) {
        if (event.button !== 0 || event.target.closest('.gathering-node')) return;
        pan.value = { id: event.pointerId, x: event.clientX, y: event.clientY, left: field.value.scrollLeft, top: field.value.scrollTop };
        field.value.setPointerCapture(event.pointerId);
    }
    function movePan(event) {
        if (pan.value?.id !== event.pointerId) return;
        field.value.scrollLeft = pan.value.left - (event.clientX - pan.value.x);
        field.value.scrollTop = pan.value.top - (event.clientY - pan.value.y);
    }
    function stopPan(event) {
        if (pan.value?.id !== event.pointerId) return;
        pan.value = null;
        if (field.value.hasPointerCapture(event.pointerId)) field.value.releasePointerCapture(event.pointerId);
    }
    function positionTooltip(event) {
        if (!tooltip.value) return;
        const bounds = tooltip.value.getBoundingClientRect();
        const left = event.clientX + bounds.width + 12 > innerWidth - 8 ? event.clientX - bounds.width - 12 : event.clientX + 12;
        const top = event.clientY + bounds.height + 12 > innerHeight - 8 ? event.clientY - bounds.height - 12 : event.clientY + 12;
        Object.assign(tipPosition, { left: Math.max(8, left)+'px', top: Math.max(8, top)+'px' });
    }
    async function showTooltip(event, node) { tooltipId.value = node.id; await nextTick(); positionTooltip(event); }
    function cancelOnExit() {
        if (!attempt.value) return;
        const form = new FormData();
        form.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        navigator.sendBeacon(page.cancelUrl, form);
    }
    const disconnected = () => warn(t('Связь с картой потеряна. Выполняется переподключение.'), 'is-warn');
    function pageHide() {
        if (disposed) return;
        disposed = true;
        cancelAnimationFrame(frame);
        clearTimeout(noticeTimer);
        cancelOnExit();
        window.parent.setMapHiddenForGathering?.(false);
        channel?.stopListening('.gathering.map.updated', refresh);
        window.Echo?.leave(channelName);
        connection?.unbind('connected', refresh);
        connection?.unbind('unavailable', disconnected);
    }
    function pageShow(event) { if (event.persisted && disposed) window.location.reload(); }
    onMounted(() => {
        window.parent.setMapHiddenForGathering?.(true);
        requestAnimationFrame(() => {
            if (!field.value) return;
            field.value.scrollLeft = Math.max(0, (field.value.scrollWidth - field.value.clientWidth) / 2);
            field.value.scrollTop = Math.max(0, (field.value.scrollHeight - field.value.clientHeight) / 2);
        });
        frame = requestAnimationFrame(tick);
        if (window.Echo && page.mapId > 0) {
            channel = window.Echo.channel(channelName).listen('.gathering.map.updated', refresh);
            connection = window.Echo.connector?.pusher?.connection;
            connection?.bind('connected', refresh);
            connection?.bind('unavailable', disconnected);
        } else warn(t('Не удалось подключиться к обновлениям карты.'));
        window.addEventListener('pagehide', pageHide);
        window.addEventListener('pageshow', pageShow);
        window.addEventListener('focus', refresh);
    });
    onBeforeUnmount(() => {
        pageHide();
        window.removeEventListener('pagehide', pageHide);
        window.removeEventListener('pageshow', pageShow);
        window.removeEventListener('focus', refresh);
    });
    return { nodes, professions, attempt, selectedId, selected, enabled, emptyMessage, lastResult, inventory, busy, stale, modalVisible, modalError, progress, notice, field, pan, tooltip, tooltipId, tipNode, tipPosition, start, select, cancel, refresh, startPan, movePan, stopPan, showTooltip, positionTooltip };
}
