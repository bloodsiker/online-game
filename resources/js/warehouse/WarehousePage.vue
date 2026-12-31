<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { everySecond } from '../shared/timers.js';
import { useGamePage } from '../shared/useGamePage.js';
import GameTabs from '../shared/GameTabs.vue';
import GameFrame from '../shared/GameFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import ShopAmount from '../shop/ShopAmount.vue';
import { money, itemTooltip } from '../shop/display.js';
import WarehouseDeliveryModal from './WarehouseDeliveryModal.vue';
import WarehouseBuild from './WarehouseBuild.vue';
import SettingsSelect from '../settings/SettingsSelect.vue';

const props = defineProps({ initialPage: { type: Object, required: true }, initialMessage: String });
const deliveryDialog = ref(null);
let clockOffset = (props.initialPage.serverTime ?? Date.now() / 1000) * 1000 - Date.now();
const now = ref(Date.now() + clockOffset);
let timer;
let nextDeliveryRefresh = 0;
const selected = reactive({});
const counts = reactive(Object.fromEntries(props.initialPage.items.map(item => [item.key, item.count])));
const { page, busy, stale, message, failed, notice, follow, navigate, mutate, refresh } = useGamePage(props.initialPage, {
    valid: data => ['put', 'take', 'logs', 'remote', 'build'].includes(data?.mode) && Array.isArray(data.items),
    fallback: props.initialPage.labels['Не удалось обновить хранилище.'],
    result(data) {
        if (data.success === true) deliveryDialog.value?.close();
        if (page.value.mode === 'put' && Array.isArray(data.storedItems) && data.storedItems.length > 0) {
            const lines = data.storedItems.map(item => `${item.name} — ${item.count} ${t('шт.')}`);
            window.top.openGameMessageModal?.({
                title: t('Оставлены на хранение'),
                message: lines.join('\n'),
            });
        }
        if (data.wallet) window.parent.sendToFrame?.('character-frame', data.wallet, window.location.origin);
    },
    applied(next) {
        clockOffset = (next.serverTime ?? Date.now() / 1000) * 1000 - Date.now();
        now.value = Date.now() + clockOffset;
        for (const key of Object.keys(selected)) delete selected[key];
        for (const key of Object.keys(counts)) delete counts[key];
        next.items.forEach(item => { counts[item.key] = item.count; });
        if (!next.clan) window.parent.sendToFrame?.('character-frame', { money: next.money, diamond: next.diamonds }, window.location.origin);
    },
});
notice(props.initialMessage);
const blocked = computed(() => busy.value || stale.value);
const showDepositor = computed(() => page.value.clan && page.value.mode === 'take');
const columns = computed(() => showDepositor.value ? 5 : 4);
const t = key => page.value.labels[key] || key;
const pages = computed(() => Object.entries(page.value.pagination?.pages ?? {}));
const deliveries = computed(() => (page.value.deliveries || []).map(delivery => {
    const seconds = Math.max(0, Math.ceil(delivery.arrivesAt - now.value / 1000));
    return { ...delivery, seconds, percent: delivery.delivered ? 100 : Math.min(100, Math.max(0, (now.value / 1000 - delivery.startedAt) * 100 / Math.max(1, delivery.arrivesAt - delivery.startedAt))) };
}).filter(delivery => !delivery.delivered || (delivery.deliveredAt && now.value / 1000 - delivery.deliveredAt < 60)));
function remainingLabel(seconds) {
    const minutes = Math.floor(seconds / 60);
    const remainder = seconds % 60;
    return [minutes ? `${minutes}${t('м')}` : '', remainder ? `${remainder}${t('с')}` : ''].filter(Boolean).join(' ') || `0${t('с')}`;
}
function openDelivery() { notice(''); deliveryDialog.value.open(); }
function selectRemoteWarehouse(id) {
    const warehouse = page.value.linkedWarehouses.find(item => String(item.id) === String(id));
    if (warehouse && !busy.value) navigate(warehouse.url);
}
function sendDelivery({ items, requestId, speedLevel }) {
    if (blocked.value || !page.value.canDeliver || page.value.mode !== 'remote') return;
    const body = new URLSearchParams({ source_id: page.value.remoteWarehouseId, request_id: requestId, speed_level: speedLevel });
    for (const [id, count] of Object.entries(items)) body.set(`items[${id}]`, count);
    mutate(page.value.deliveryUrl, body);
}
onMounted(() => {
    timer = everySecond(() => {
        now.value = Date.now() + clockOffset;
        if (!busy.value && deliveries.value.some(delivery => !delivery.delivered && delivery.seconds === 0) && Date.now() >= nextDeliveryRefresh) {
            nextDeliveryRefresh = Date.now() + 5000;
            refresh();
        }
    });
});
onBeforeUnmount(() => { timer?.(); deliveryDialog.value?.close(); });

function transfer() {
    if (blocked.value || !['put', 'take'].includes(page.value.mode)) return;
    const body = new URLSearchParams();
    for (const item of page.value.items) {
        if (!selected[item.key]) continue;
        body.set(`item[${item.key}][selected]`, '1');
        body.set(`item[${item.key}][count]`, String(Math.max(1, Math.min(item.count, Number.parseInt(counts[item.key], 10) || 1))));
    }
    mutate(page.value.actionUrl, body);
}
</script>

<template>
    <div class="warehouse-page" :aria-busy="busy">
        <GameFrame>
            <template #header><GameTabs :tabs="page.tabs" :active="page.mode" :exit="page.exit" @follow="follow" /></template>
            <table class="coll w100 p10h p2v brd2-all" border="0" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l">
                <td v-if="page.clan" align="left" nowrap><b>{{ t('Клан:') }}</b> {{ page.clanName }}</td>
                <td v-else align="left" nowrap><b>{{ t('Монет:') }}</b>
                    &nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt="">&nbsp;{{ money(page.money) }}</b>
                    &nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle" alt="">&nbsp;{{ money(page.diamonds) }}</b>
                </td>
                <td v-if="page.clan" align="center" nowrap><b>{{ t('Уровень хранилища:') }}</b> <b class="redd">{{ page.warehouseLevel }}</b></td>
                <td v-if="page.mode === 'logs'" align="right"><b>{{ t('Хранилище:') }}</b> {{ page.structureName }}</td>
                <td v-else align="right" nowrap><b>{{ t(page.clan ? 'Вместимость хранилища:' : 'Вместимость:') }}</b> <b class="redd">{{ page.used }}/{{ page.capacity }}</b></td>
            </tr></tbody></table>
            <div v-if="page.mode === 'remote'" class="warehouse-remote">
                <label for="remote-warehouse"><b>{{ t('Хранилище:') }}</b></label>
                <SettingsSelect id="remote-warehouse" name="remote-warehouse" :model-value="page.remoteWarehouseId"
                                :options="page.linkedWarehouses.map(warehouse => ({ value: warehouse.id, label: warehouse.label }))"
                                :disabled="busy" :label="t('Выбрать город')" @update:model-value="selectRemoteWarehouse" />
                <span v-if="page.canDeliver" class="butt1 pointer warehouse-delivery-trigger"><span><input type="button" :value="t('Доставить предметы')" :disabled="blocked || !page.items.length" @click="openDelivery"></span></span>
                <p>{{ t(page.canDeliver ? 'Предметы можно забрать на месте или заказать доставку в текущее хранилище.' : 'Только просмотр. Чтобы положить или забрать предметы, посетите это хранилище.') }}</p>
            </div>
            <div v-if="deliveries.length" class="warehouse-deliveries">
                <div v-for="delivery in deliveries" :key="delivery.id" class="warehouse-delivery-status">
                    <div><b>{{ t('Доставка') }} #{{ delivery.id }}</b>: {{ delivery.source }} → {{ delivery.target }} ({{ delivery.quantity }})</div>
                    <progress class="warehouse-delivery-progress" :value="delivery.percent" max="100" :aria-label="`${t('Доставка')} #${delivery.id}`"></progress>
                    <span>{{ delivery.delivered ? t('Доставлено') : `${t('В пути')}: ${remainingLabel(delivery.seconds)}` }}</span>
                </div>
            </div>
            <div v-if="message || (stale && !busy)" class="warehouse-notice" :class="{ 'warehouse-notice--error': failed }" role="status">
                {{ message }} <b v-if="stale && !busy" class="butt2 pointer"><b><input type="button" :value="t('Обновить')" :disabled="busy" @click="refresh"></b></b>
            </div>
            <br>
            <form v-if="['put', 'take'].includes(page.mode)" :action="page.actionUrl" method="post" @submit.prevent="transfer">
                <table id="item_list" class="coll w100 brd2-all" border="0" cellspacing="0" cellpadding="0">
                    <colgroup><col width="70"><col width="80"><col width="60"><col class="p6h"><col v-if="showDepositor" width="120"></colgroup>
                    <tbody>
                        <template v-for="position in ['top', 'bottom']" :key="position">
                            <tr height="17" class="bg_l">
                                <td class="brd2-top brd2" align="center"><b class="butt2 pointer" style="margin-bottom:3px"><b><input :value="page.actionLabel" type="submit" class="sell-item" :disabled="blocked"></b></b></td>
                                <td class="brd2-top brd2" align="center">{{ t('К-во (шт)') }}</td><td class="brd2-top brd2"></td>
                                <td class="brd2-top brd2" align="center">{{ t(page.clan ? 'Предмет' : 'Товар') }}</td>
                                <td v-if="showDepositor" class="brd2-top brd2" align="center">{{ t('Владелец') }}</td>
                            </tr>
                            <template v-if="position === 'top'">
                                <tr v-for="item in page.items" :key="item.id" height="17" class="brd2-top brd2" align="center">
                                    <td nowrap class="sell-item-checkbox"><label :for="`warehouse-${page.mode}-${item.id}`">
                                        <input :id="`warehouse-${page.mode}-${item.id}`" v-model="selected[item.key]" type="checkbox" class="input-custom" :name="`item[${item.key}][selected]`" :aria-label="item.name" :disabled="blocked"><span class="custom-checkbox"></span>
                                    </label></td>
                                    <td nowrap><div class="cart-amount-sell-price"><ShopAmount v-model="counts[item.key]" :max="item.count" :disabled="blocked" /></div></td>
                                    <td class="warehouse-icon-cell"><ItemIcon as="div" class="warehouse-icon" :id="item.itemId" :image="item.image" :name="item.name"
                                                  :framed="false" :enhancements="page.tooltips?.[item.itemId]" /></td>
                                    <td align="left"><a :href="item.infoUrl" class="b warehouse-item-name">{{ item.name }}</a><br>
                                        <span :title="t('Тип предмета')"><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle" alt=""> {{ item.typeName }}</span>
                                    </td>
                                    <td v-if="showDepositor" align="center"><span class="depositor-label" :title="`${t('Положил:')} ${item.depositor ?? ''}`">{{ item.depositor }}<br><span>{{ item.date }}</span></span></td>
                                </tr>
                                <tr v-if="page.clan && !page.items.length"><td :colspan="columns" align="center" style="padding:10px">{{ t('Хранилище клана пусто') }}</td></tr>
                            </template>
                        </template>
                    </tbody>
                </table>
            </form>
            <table v-else-if="page.mode === 'remote'" class="coll w100 brd2-all" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                    <tr class="bg_l"><th>{{ t('Предмет') }}</th><th>{{ t('К-во (шт)') }}</th><th v-if="page.clan">{{ t('Положил:') }}</th></tr>
                    <tr v-for="item in page.items" :key="item.id" class="brd2-top">
                        <td><div class="warehouse-remote-item"><ItemIcon as="div" class="warehouse-icon" :id="item.itemId" :image="item.image" :name="item.name"
                                                  :framed="false" :enhancements="page.tooltips?.[item.itemId]" />
                            <div><a :href="item.infoUrl" class="b warehouse-item-name">{{ item.name }}</a><br><span><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" alt=""> {{ item.typeName }}</span></div></div></td>
                        <td align="center">{{ item.count }}</td><td v-if="page.clan" align="center">{{ item.depositor }}<br>{{ item.date }}</td>
                    </tr>
                    <tr v-if="!page.items.length"><td :colspan="page.clan ? 3 : 2" align="center" style="padding:10px">{{ t('Хранилище пусто') }}</td></tr>
                </tbody>
            </table>
            <WarehouseBuild v-else-if="page.mode === 'build'" :build="page.build" :blocked="blocked" @contribute="body => mutate(page.build.contributeUrl, body)" @upgrade="body => mutate(page.build.contributeUrl, body)" @navigate="url => navigate(url)" />
            <template v-else>
                <table class="coll w100 brd2-all" border="0" cellspacing="0" cellpadding="0"><colgroup><col width="130"><col width="50"><col><col width="60"><col width="130"></colgroup><tbody>
                    <tr height="17" class="bg_l"><td v-for="label in ['Дата', 'Игрок', 'Предмет', 'К-во', 'Действие']" :key="label" class="brd2 p6h" align="center"><b>{{ t(label) }}</b></td></tr>
                    <tr v-for="item in page.items" :key="item.id" height="17" class="brd2-top">
                        <td class="brd2 p6h warehouse-log-date" align="center">{{ item.date }}</td><td class="brd2 p6h" align="center">{{ item.user }}</td>
                        <td class="brd2 p6h" align="left"><span v-if="item.image" :data-id="item.itemId" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="item.image" class="warehouse-log-image" alt=""></span> {{ item.name }}</td>
                        <td class="brd2 p6h" align="center">{{ item.count }}</td><td class="brd2 p6h" align="center"><span :class="item.isPut ? 'action-put' : 'action-take'">{{ item.action }}</span></td>
                    </tr>
                    <tr v-if="!page.items.length"><td colspan="5" align="center" style="padding:10px">{{ t('Журнал пуст') }}</td></tr>
                </tbody></table>
                <table v-if="page.pagination?.last > 1" border="0" cellspacing="0" cellpadding="0" class="pg w100" style="margin-top:6px"><tbody><tr>
                    <td width="100%"></td>
                    <td v-if="Number(pages[0]?.[0]) > 1" class="pg-inact"><a :href="page.pagination.firstUrl" class="pg-inact_lnk" @click="follow($event, page.pagination.firstUrl)">1</a></td>
                    <td v-if="Number(pages[0]?.[0]) > 2">…</td>
                    <td v-for="[number, url] in pages" :key="number" :class="Number(number) === page.pagination.current ? 'pg-act' : 'pg-inact'"><a :href="url" :class="Number(number) === page.pagination.current ? 'pg-act_lnk' : 'pg-inact_lnk'" @click="follow($event, url)">{{ number }}</a></td>
                    <td v-if="Number(pages.at(-1)?.[0]) < page.pagination.last - 1">…</td>
                    <td v-if="Number(pages.at(-1)?.[0]) < page.pagination.last" class="pg-inact"><a :href="page.pagination.lastUrl" class="pg-inact_lnk" @click="follow($event, page.pagination.lastUrl)">{{ page.pagination.last }}</a></td>
                    <td><a v-if="page.pagination.previous" :href="page.pagination.previous" @click="follow($event, page.pagination.previous)">«</a><span v-else>«</span></td>
                    <td><a v-if="page.pagination.next" :href="page.pagination.next" @click="follow($event, page.pagination.next)">»</a><span v-else>»</span></td>
                </tr></tbody></table>
            </template>
        </GameFrame>
        <WarehouseDeliveryModal ref="deliveryDialog" :items="page.mode === 'remote' ? page.items : []" :tooltips="page.tooltips" :labels="page.labels" :speed-options="page.speedOptions || []" :busy="blocked" :error="failed ? message : ''" @send="sendDelivery" />
    </div>
</template>
