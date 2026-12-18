<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { createTradeState } from './state.js';
import { tradeRequest } from './request.js';
import TradePanel from './TradePanel.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { itemTooltip, money, t } from '../shop/display.js';

const props = defineProps({ uuid: String, initialState: Object, urls: Object });
const quantityItem = ref(null), quantity = ref(1), quantityInput = ref(null);
let realtime, expiryTimer, tooltipTarget;
const tooltipRequests = new Map();
function hideTooltip() { tooltipTarget = null; window.hideItemTooltip?.(); }
const trade = createTradeState(props.initialState, {
    request: tradeRequest, urls: props.urls, t,
    applied(data) {
        hideTooltip();
        window.itemTooltip = {};
        window.parent.sendToFrame?.('character-frame', { money: data.wallet, diamond: data.diamonds }, window.location.origin);
    },
});
const { state, draft, busy, stale, dirty, message, failed, own, other, active, blocked, confirmed } = trade;
const live = computed(() => ['pending', 'active'].includes(state.value.status));
const available = computed(() => state.value.inventory.filter(row => trade.remaining(row) > 0));
const ownItems = computed(() => Object.entries(draft.items).flatMap(([id, count]) => {
    const item = state.value.inventory.find(row => row.backpack_id === Number(id)) || own.value.items.find(row => row.backpack_id === Number(id));
    return item && Number(count) > 0 ? [{ ...item, count: Number(count) }] : [];
}));
const participants = computed(() => [
    { ...own.value, own: true, items: ownItems.value, money: Number(draft.money) || 0, confirmed: confirmed.value },
    { ...other.value, own: false, confirmed: other.value.confirmed && !dirty.value },
]);
const quantityRow = computed(() => state.value.inventory.find(row => row.backpack_id === quantityItem.value?.backpack_id));
const quantityMax = computed(() => quantityRow.value ? trade.remaining(quantityRow.value) : 0);
function clampQuantity(value) { quantity.value = Math.max(1, Math.min(quantityMax.value, Math.trunc(Number(value) || 1))); }
async function choose(row) {
    if (blocked.value) return;
    hideTooltip();
    if (dirty.value) await trade.save();
    if (blocked.value) return;
    row = state.value.inventory.find(item => item.backpack_id === row.backpack_id);
    if (!row) return;
    const remaining = trade.remaining(row);
    if (remaining <= 1 || !row.stackable) { trade.add(row, remaining); return; }
    quantityItem.value = row;
    quantity.value = 1;
    await nextTick(); quantityInput.value?.focus(); quantityInput.value?.select();
}
function addQuantity() {
    if (blocked.value || !quantityItem.value || !quantityMax.value) return;
    clampQuantity(quantity.value);
    trade.add(quantityRow.value, quantity.value);
    quantityItem.value = null;
}
async function showTooltip(event) {
    const element = event.currentTarget;
    if (typeof itemTooltipTopWindow === 'function' && itemTooltipTopWindow().gameSettings?.show_item_tooltips === false) return;
    tooltipTarget = element;
    const id = element.dataset.id;
    if (!window.itemTooltip[id]) {
        if (!tooltipRequests.has(id)) tooltipRequests.set(id, tradeRequest(props.urls.tooltip.replace('__ITEM__', id)));
        try { window.itemTooltip[id] = (await tooltipRequests.get(id)).tooltip; }
        catch { return; }
        finally { tooltipRequests.delete(id); }
    }
    if (tooltipTarget === element && element.isConnected) itemTooltip({ currentTarget: element, clientX: event.clientX, clientY: event.clientY }, true);
}
function scheduleExpiry() {
    clearTimeout(expiryTimer);
    if (!live.value || !state.value.expires_at) return;
    const serverNow = Date.parse(state.value.server_time) || Date.now();
    expiryTimer = setTimeout(() => { trade.expire(); realtime?.scheduleSync(0); }, Math.max(1000, Date.parse(state.value.expires_at) - serverNow + 250));
}
watch(state, () => {
    if (!active.value || !state.value.can_trade || !quantityMax.value) quantityItem.value = null;
    else if (quantityItem.value) clampQuantity(quantity.value);
    scheduleExpiry();
    if (!live.value) realtime?.stop();
});
function visible() { if (!document.hidden) realtime?.scheduleSync(0); }
function suspend() { realtime?.stop(); clearTimeout(expiryTimer); trade.stop(); hideTooltip(); }
function restore(event) { if (event.persisted && live.value) { trade.resume(); realtime?.start(); } }
onMounted(() => {
    if (live.value) { realtime = new window.PlayerTradeRealtime({ uuid: props.uuid, sync: trade.refresh }); realtime.start(); scheduleExpiry(); }
    document.addEventListener('visibilitychange', visible);
    window.addEventListener('pagehide', suspend);
    window.addEventListener('pageshow', restore);
});
onBeforeUnmount(() => {
    suspend(); document.removeEventListener('visibilitychange', visible);
    window.removeEventListener('pagehide', suspend); window.removeEventListener('pageshow', restore);
});
</script>

<template><div class="player-trade" :class="{ 'is-blocked': stale || !state.can_trade }" :aria-busy="busy">
    <nav class="player-trade__nav" :aria-label="t('Торговля')"><span class="player-trade__tab is-active">{{ t('Торговля') }}</span><button v-if="live" class="player-trade__tab" type="button" :disabled="busy" @click="trade.cancel">{{ t('Прервать торговлю') }}</button></nav>
    <div class="player-trade__notice" :class="{ 'is-error': failed }" role="status">{{ message }} <GameButton v-if="stale && !busy" small label="Обновить" @press="trade.manualRefresh" /></div>
    <div v-if="live && !state.can_trade" class="player-trade__proximity-notice" role="alert">{{ state.block_message }}</div>
    <section v-if="state.status === 'pending'" class="player-trade__waiting"><TradePanel :title="t('Ожидаем ответа игрока')"><p>{{ t('Предложение отправлено игроку :name. Окно обновится автоматически после принятия.', { name: state.target.name }) }}</p><div class="player-trade__actions"><GameButton small label="Отменить предложение" :disabled="busy" @press="trade.cancel" /></div></TradePanel></section>
    <div v-else-if="active" class="player-trade__layout">
        <section class="player-trade__inventory" :aria-label="t('Рюкзак')"><TradePanel :title="t('Рюкзак')">
            <div class="player-trade__inventory-head">{{ t('Предметов:') }} {{ available.length }}</div>
            <div class="player-trade__inventory-list"><ItemIcon v-for="row in available" :key="row.backpack_id" as="button" type="button" class="player-trade__inventory-item"
                      :id="row.item_id" :image="row.image" :name="row.name" :framed="false" :tooltip="false" :enhancements="row"
                      :aria-label="`${t('Добавить в предложение')}: ${row.name}`" :disabled="blocked"
                      @mouseenter="showTooltip" @mouseleave="hideTooltip" @click="choose(row)">
                <span v-if="trade.remaining(row) > 1" class="player-trade__item-count">{{ trade.remaining(row) }}</span>
            </ItemIcon><div v-if="!available.length" class="player-trade__empty">{{ t('В рюкзаке нет предметов, которые можно передать.') }}</div></div>
        </TradePanel></section>
        <section v-for="participant in participants" :key="participant.own ? 'own' : 'partner'" class="player-trade__participant" :aria-label="participant.name"><TradePanel :title="participant.name">
            <div class="player-trade__offer">
                <ItemIcon v-for="item in participant.items" :key="item.backpack_id" :as="participant.own ? 'button' : 'div'"
                          :type="participant.own ? 'button' : undefined" class="player-trade__offer-slot"
                          :id="item.item_id" :image="item.image" :name="item.name" :framed="false" :tooltip="false" :enhancements="item"
                          :aria-label="`${item.name} ×${item.count}`" :disabled="participant.own ? blocked : undefined"
                          @mouseenter="showTooltip" @mouseleave="hideTooltip" @click="participant.own && trade.remove(item.backpack_id)">
                    <span class="player-trade__offer-count">{{ item.count }}</span>
                </ItemIcon>
                <div v-for="slot in Math.max(0, 9 - participant.items.length)" :key="`empty-${slot}`" class="player-trade__offer-slot"></div>
            </div>
            <form v-if="participant.own" method="post" :action="urls.confirm" :aria-label="t('Торговля')" @submit.prevent="trade.ready">
                <table class="player-trade__money-box" border="0" cellspacing="0" cellpadding="0"><tbody><tr><td colspan="2" class="player-trade__money-title"><label for="trade-money-input">{{ t('Деньги:') }}</label></td></tr><tr><td colspan="2"><div class="player-trade__money-line"><GameButton small type="submit" :label="confirmed ? 'Не готов' : 'Готов'" :disabled="blocked" /><span class="player-trade__money-value"><input id="trade-money-input" name="money" class="player-trade__money-input" type="number" min="0" :max="state.wallet" step="1" required :value="draft.money" :disabled="blocked" @input="trade.setMoney($event.target.value)"><img src="/img/icon/m_game.gif" :alt="t('Монеты')"></span></div></td></tr></tbody></table>
            </form>
            <table v-else class="player-trade__money-box" border="0" cellspacing="0" cellpadding="0"><tbody><tr><td colspan="2" class="player-trade__money-title">{{ t('Деньги:') }}</td></tr><tr><td colspan="2"><div class="player-trade__money-line"><span class="player-trade__ready" :class="{ 'is-ready': participant.confirmed }">{{ t(participant.confirmed ? 'Готов к обмену' : 'Не готов') }}</span><span class="player-trade__money-value"><img src="/img/icon/m_game.gif" :alt="t('Монеты')">{{ money(participant.money) }}</span></div></td></tr></tbody></table>
            <table class="player-trade__summary" border="0" cellspacing="0" cellpadding="0"><tbody><tr><th>{{ t('Сумма:') }}</th><td><span class="player-trade__money-value"><img src="/img/icon/m_game.gif" :alt="t('Монеты')">{{ money(participant.money) }}</span></td></tr><template v-if="participant.own"><tr><th>{{ t('В кошельке:') }}</th><td><span class="player-trade__money-value"><img src="/img/icon/m_game.gif" :alt="t('Монеты')">{{ money(state.wallet) }}</span></td></tr><tr><td colspan="2"><span class="player-trade__ready" :class="{ 'is-ready': confirmed }">{{ t(confirmed ? 'Готов к обмену' : 'Не готов') }}</span></td></tr></template></tbody></table>
            <div v-if="participant.own" class="player-trade__actions"><GameButton small label="Обновить" :disabled="busy" @press="trade.manualRefresh" /> <GameButton small label="Выйти" :disabled="busy" @press="trade.cancel" /></div>
        </TradePanel></section>
    </div>
    <section v-else class="player-trade__finished"><TradePanel :title="t(state.status === 'completed' ? 'Сделка завершена' : 'Сделка отменена')"><p>{{ t(state.status === 'completed' ? 'Предметы и монеты переданы участникам.' : 'Передачи предметов и монет не произошло.') }}</p><a :href="urls.exit">{{ t('Вернуться в локацию') }}</a></TradePanel></section>
    <GameModal v-if="quantityItem && !blocked" class="player-trade__quantity-modal" :title="t('Передать предмет')" @close="quantityItem = null">
        <form class="player-trade__quantity-content" method="post" :action="urls.offer" @submit.prevent="addQuantity"><div class="player-trade__quantity-item" :data-id="quantityItem.item_id" @mouseenter="showTooltip" @mouseleave="hideTooltip">
            <ItemIcon class="player-trade__quantity-icon" :image="quantityItem.image" :name="quantityItem.name"
                      :framed="false" :tooltip="false" :enhancements="quantityItem" />
            <b>{{ quantityItem.name }}</b>
        </div><label for="trade-quantity-input">{{ t('Количество для передачи') }}</label>
            <div class="player-trade__quantity-controls"><GameButton small label="−" :disabled="quantity <= 1" @press="clampQuantity(Number(quantity) - 1)" /><input id="trade-quantity-input" ref="quantityInput" v-model="quantity" name="count" type="number" min="1" :max="quantityMax" step="1" required autocomplete="off" @change="clampQuantity(quantity)"><GameButton small label="+" :disabled="quantity >= quantityMax" @press="clampQuantity(Number(quantity) + 1)" /><GameButton small label="Все" @press="clampQuantity(quantityMax)" /></div>
            <div>{{ t('Доступно:') }} <b>{{ quantityMax }}</b></div><div class="player-trade__actions"><GameButton type="submit" label="Добавить" /><GameButton label="Отмена" @press="quantityItem = null" /></div>
        </form>
    </GameModal>
</div></template>
