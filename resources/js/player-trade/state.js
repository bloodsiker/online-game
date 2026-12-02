import { computed, reactive, ref, shallowRef } from 'vue';

// Serialize writes and reads. Never replay a write after a lost response.
export function createTradeState(initial, { request, urls, t = key => key, applied = () => {} }) {
    const state = shallowRef(initial);
    const draft = reactive({ items: {}, money: 0 });
    const busy = ref(false), stale = ref(false), dirty = ref(false), message = ref(''), failed = ref(false);
    const own = computed(() => state.value[state.value.my_side]);
    const other = computed(() => state.value[state.value.my_side === 'initiator' ? 'target' : 'initiator']);
    const active = computed(() => state.value.status === 'active');
    const blocked = computed(() => busy.value || stale.value || !active.value || !state.value.can_trade);
    const confirmed = computed(() => own.value.confirmed && !dirty.value);
    let timer, reading, syncPending = false, stopped = false;
    const peerOffer = () => JSON.stringify([other.value.items, other.value.money]);
    const changed = () => new Error(t('Предложение изменилось. Проверьте предметы и монеты перед подтверждением.'));

    function notice(text = '', error = false) { message.value = text; failed.value = error; }
    function resetDraft() {
        draft.items = Object.fromEntries(own.value.items.map(item => [item.backpack_id, item.count]));
        draft.money = own.value.money;
    }
    function apply(data) {
        if (!Array.isArray(data?.inventory) || !['initiator', 'target'].includes(data.my_side) || !data.initiator || !data.target || !data.offer_token) throw new Error(t('Не удалось выполнить действие.'));
        state.value = data;
        stale.value = false;
        if (!active.value || !data.can_trade) { clearTimeout(timer); dirty.value = false; }
        if (!dirty.value) resetDraft();
        applied(data);
    }
    resetDraft();

    function load() {
        if (reading) return reading;
        reading = request(urls.state, 'GET').then(data => { if (!stopped) apply(data); }).catch(error => {
            stale.value = true;
            throw error;
        }).finally(() => { reading = null; });
        return reading;
    }
    async function refresh() {
        if (stopped) return;
        if (busy.value) { syncPending = true; return; }
        try { await load(); } catch (error) { notice(error.message, true); }
    }
    async function operate(action) {
        if (stopped || busy.value) return;
        busy.value = true;
        clearTimeout(timer);
        try {
            if (reading) await reading;
            if (stopped) return;
            await action();
            notice();
        } catch (error) {
            // A rejected or interrupted write is reconciled with the server before allowing another.
            dirty.value = false;
            try { await load(); } catch { /* Keep writes blocked until a successful refresh. */ }
            notice(error.message || t('Не удалось выполнить действие.'), true);
        } finally {
            busy.value = false;
            if (syncPending && !stopped) { syncPending = false; void refresh(); }
        }
    }
    function touch() {
        dirty.value = true;
        clearTimeout(timer);
        timer = setTimeout(save, 300);
    }
    function setMoney(value) {
        if (blocked.value) return;
        draft.money = value;
        touch();
    }
    function remaining(row) { return Math.max(0, row.count - (Number(draft.items[row.backpack_id]) || 0)); }
    function add(row, count) {
        if (blocked.value) return;
        const quantity = Math.min(remaining(row), Math.max(1, Math.trunc(Number(count) || 1)));
        if (!quantity) return;
        draft.items[row.backpack_id] = (Number(draft.items[row.backpack_id]) || 0) + quantity;
        touch();
    }
    function remove(id) { if (!blocked.value) { delete draft.items[id]; touch(); } }
    async function persist() {
        if (!dirty.value) return;
        if (!active.value || !state.value.can_trade || stale.value) throw new Error(state.value.block_message || t('Сделка больше не активна.'));
        const amount = Number(draft.money);
        if (!Number.isSafeInteger(amount) || amount < 0 || amount > state.value.wallet) throw new Error(t('Недостаточно монет для такого предложения.'));
        const items = Object.entries(draft.items).map(([id, count]) => ({ backpack_id: Number(id), count: Number(count) }));
        await request(urls.offer, 'PUT', { items, money: amount });
        dirty.value = false;
        await load();
    }
    function save() { if (!blocked.value && dirty.value) return operate(persist); }
    function ready() {
        if (blocked.value) return;
        const intent = !confirmed.value, peer = peerOffer(), token = state.value.offer_token;
        const hadDraft = dirty.value;
        return operate(async () => {
            if (hadDraft) await persist();
            if (intent && (peer !== peerOffer() || (!hadDraft && token !== state.value.offer_token))) throw changed();
            if (!active.value || !state.value.can_trade || stale.value) throw new Error(state.value.block_message || t('Сделка больше не активна.'));
            await request(urls.confirm, 'POST', { confirmed: intent, offer_token: state.value.offer_token });
            await load();
        });
    }
    function manualRefresh() { return operate(async () => { if (dirty.value && !stale.value) await persist(); else await load(); }); }
    function cancel() {
        return operate(async () => { await request(urls.cancel, 'POST', {}); dirty.value = false; await load(); });
    }
    function expire() { stale.value = true; clearTimeout(timer); }
    function stop() { stopped = true; clearTimeout(timer); }
    function resume() { stopped = false; stale.value = true; }

    return { state, draft, busy, stale, dirty, message, failed, own, other, active, blocked, confirmed, remaining, add, remove, setMoney, refresh, manualRefresh, save, ready, cancel, expire, stop, resume };
}
