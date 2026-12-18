<script setup>
import ItemIcon from '../shared/ItemIcon.vue';
import { computed, reactive, ref, watch } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import GameFrame from '../shared/GameFrame.vue';
import GameTabs from '../shared/GameTabs.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import AuctionEditor from './AuctionEditor.vue';
import { t, money, itemTooltip } from '../shop/display.js';
const props = defineProps({ initialPage: Object, initialMessage: String });
const { page, busy, stale, message, failed, notice, follow, navigate, mutate, refresh } = useGamePage(props.initialPage, {
    valid: value => value?.kind && Array.isArray(value.rows) && Array.isArray(value.tabs),
    fallback: t('Не удалось обновить аукцион.'),
    applied(data) { window.parent.sendToFrame?.('character-frame', { money: data.money, diamond: data.diamonds }, window.location.origin); },
});
notice(props.initialMessage);
const blocked = computed(() => busy.value || stale.value);
const filters = reactive({});
const counts = reactive({});
const confirmation = ref(null);
watch(page, data => { Object.keys(filters).forEach(key => delete filters[key]); Object.assign(filters, { name: '', type: '', count_min: '', count_max: '', matching: '1', ...data.filter }); }, { immediate: true });
const editor = computed(() => ['new_lot', 'new_order', 'edit_lot'].includes(page.value.kind));
const rows = computed(() => page.value.rows.filter(row => {
    if (page.value.kind !== 'buy') return true;
    const filter = page.value.filter;
    const name = String(filter.name ?? filter.title ?? '').trim().toLocaleLowerCase();
    const type = filter.type || filter.kind;
    return (!name || String(row.name).toLocaleLowerCase().includes(name)) && (!type || type === row.type) && (!filter.count_min || row.count >= Number(filter.count_min)) && (!filter.count_max || row.count <= Number(filter.count_max));
}));
const headers = computed(() => ({ buy: ['', 'Название', 'Продавец', 'Кол-во', 'Цена', 'Цена за шт', 'Купить'], my_lot: ['', 'Название', 'Кол-во', 'Цена', 'Цена за шт', 'Действия'], exchange: ['', 'Название', 'Покупатель', 'Требуется', 'Цена за шт', 'Продать кол-во', 'Продать'], my_orders: ['', 'Название', 'Кол-во', 'Цена за шт', 'Общая сумма', 'Действие'], claims: ['', 'Название', 'Кол-во', 'Получено', 'Действие'], sale_proceeds: ['Предмет', 'Сумма', 'Действие'] }[page.value.kind] || []));
function filter(reset = false) { const url = new URL(page.value.url); if (!reset) for (const [key, value] of Object.entries(filters)) if (value !== '' && value != null) url.searchParams.set(`filter[${key}]`, value); navigate(url.href); }
function act(url, values = {}) { if (blocked.value) return; mutate(url, new URLSearchParams(values)); }
function ask(row, action) {
    if (blocked.value) return;
    confirmation.value = { row, url: action === 'buy' ? row.buyUrl : row.cancelUrl, label: t(action === 'buy' ? 'Купить' : 'Отменить'), text: action === 'buy' ? `${t('Купить')} «${row.name}» ×${row.count} ${t('за')} ${money(row.price)} ${t('монет')}?` : `${t('Отменить')} «${row.name}»?` };
}
function confirm() { const data = confirmation.value; confirmation.value = null; if (data) act(data.url); }
function privateMessage(name) { try { const frame = window.parent.document.getElementById('chat-frame')?.contentDocument?.getElementById('bottom-frame'); frame?.contentWindow?.postMessage({ type: 'insertPrivate', name }, window.location.origin); } catch {} }
function itemInfo(event) { if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return; event.preventDefault(); window.open(event.currentTarget.href, '', 'width=730,height=550,resizable=yes,scrollbars=yes'); }
function info(event) { event.preventDefault(); window.open(event.currentTarget.href, '', 'width=930,height=800,resizable=yes,scrollbars=yes'); }
</script>
<template><div class="auction-page" :class="`auction--${page.kind === 'sale_proceeds' ? 'claims' : page.kind}`" :aria-busy="busy">
    <div class="auction-building-switcher" style="text-align:center;padding:4px 6px 2px;margin-bottom:10px"><GameButton v-for="building in page.buildings" :key="building.url" :label="building.label" :disabled="blocked" @press="navigate(building.url)" /></div>
    <GameFrame><template #header><GameTabs :tabs="page.tabs" :active="page.kind === 'edit_lot' ? 'my_lot' : page.kind" :exit="page.exit" @follow="follow" /></template>
        <table v-if="!(['new_lot', 'edit_lot'].includes(page.kind))" class="coll w100 p10h p2v brd2-all" border="0" cellspacing="0" cellpadding="0"><tbody><tr class="bg_l"><td align="left" nowrap><b>{{ t('Монет:') }}</b>&nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt=""> {{ money(page.money) }}</b>&nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle" alt=""> {{ money(page.diamonds) }}</b></td><td v-if="page.kind === 'new_order'" align="right" nowrap style="color:#888">{{ t('Стоимость создания заявки:') }} <b>100</b> {{ t('монет + эскроу (цена × кол-во)') }}</td></tr></tbody></table>
        <div v-if="message || (stale && !busy)" class="auction-notice" :class="{ 'is-error': failed }" role="status">{{ message }} <GameButton v-if="stale && !busy" small label="Обновить" :disabled="busy" @press="refresh" /></div>
        <AuctionEditor v-if="editor" :key="page.kind" :page="page" :blocked="blocked" @act="act" @follow="follow" @navigate="navigate" />
        <template v-else>
            <form v-if="['buy', 'exchange'].includes(page.kind)" method="get" :action="page.url" class="auction-filter" @submit.prevent="filter()"><div class="auction-filter-controls">
                <label v-if="page.kind === 'exchange'" nowrap><input v-model="filters.matching" type="checkbox" name="filter[matching]" true-value="1" false-value="0" :disabled="blocked">{{ t('Подходящие') }}</label>
                <input v-model="filters.name" type="search" name="filter[name]" class="auction-search dbgl2 brd b small" :aria-label="t('Название')" maxlength="100" :disabled="blocked">
                <span nowrap>{{ t('Кол-во:') }} <input v-model="filters.count_min" type="text" inputmode="numeric" name="filter[count_min]" class="dbgl2 brd b small" style="width:30px;text-align:center" :aria-label="t('Минимальное количество')"> – <input v-model="filters.count_max" type="text" inputmode="numeric" name="filter[count_max]" class="dbgl2 brd b small" style="width:30px;text-align:center" :aria-label="t('Максимальное количество')"></span>
                <label nowrap>{{ t('Вид:') }} <select v-model="filters.type" name="filter[type]" class="dbgl2 b small" style="width:70px" :disabled="blocked"><option value="">--</option><option v-for="type in page.types" :key="type.value" :value="type.value">{{ type.label }}</option></select></label><GameButton small type="submit" label="Ок" :disabled="blocked" /><GameButton small label="Сброс" :disabled="blocked" @press="filter(true)" />
            </div></form>
            <br v-else>
            <table class="coll w100 brd2-all" border="0" cellspacing="0" cellpadding="0"><tbody>
                <template v-for="position in ['top', 'bottom']" :key="position">
                    <tr height="17" class="bg_l"><td v-for="(header, index) in headers" :key="index" class="brd2-top brd2" align="center">{{ t(header) }}</td></tr>
                    <template v-if="position === 'top'">
                        <tr v-for="(row, index) in rows" :key="row.id" height="17" class="brd2-top brd2" :class="{ bg_l: index % 2 === 1 }" align="center">
                            <template v-if="page.kind === 'sale_proceeds'"><td align="left"><b>{{ row.name }}</b> ×{{ row.count }}<br><span style="color:#888">{{ row.date }}</span></td><td><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> <b>{{ money(row.amount) }}</b></td><td><GameButton small label="забрать" :disabled="blocked" @press="act(row.takeUrl)" /></td></template>
                            <template v-else>
                                <ItemIcon as="td" class="auction-row-icon" :id="row.itemId" :framed="false" :enhancements="page.tooltips?.[row.itemId]">
                                    <template #image><img v-if="row.image" :src="row.image" :alt="row.name" class="auction-row-image"></template>
                                    <div v-if="row.count > 1 && ['buy', 'my_lot', 'claims'].includes(page.kind)" class="bpdig">{{ row.count }}</div>
                                </ItemIcon>
                                <td align="left"><a :href="row.infoUrl" @click="itemInfo" class="b" style="color:#666" :data-id="row.itemId" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ row.name }}</a><br><span><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle" alt=""> {{ row.typeName }}</span></td>
                                <td v-if="['buy', 'exchange'].includes(page.kind)" class="auction-avatar-row"><template v-if="row.user"><a href="#" :title="t('Написать в приват')" @click.prevent="privateMessage(row.user.name)"><img src="/img/icon/users-arrow.gif" width="12" height="10" alt=""></a> <a v-if="row.user.clanUrl" :href="row.user.clanUrl" target="_blank" rel="noopener"><img v-if="row.user.clanIcon" :src="row.user.clanIcon" :alt="row.user.clanName" width="13" height="13"><span v-else>[{{ row.user.clanName }}]</span></a> <b>{{ row.user.name }} [{{ row.user.level }}]</b> <a :href="row.user.infoUrl" :title="t('Информация о персонаже')" @click="info"><img src="/img/icon/info.gif" width="12" height="11" alt="i"></a></template><span v-else>{{ t('Анонимно') }}</span></td>
                                <td nowrap><b>{{ row.count }}</b></td>
                                <template v-if="page.kind === 'claims'"><td nowrap style="color:#888;font-size:10px">{{ row.date }}</td><td><GameButton small label="забрать" :disabled="blocked" @press="act(row.takeUrl)" /></td></template>
                                <template v-else>
                                    <td nowrap><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(row.price) }}</td>
                                    <td v-if="['buy', 'my_lot'].includes(page.kind)" nowrap><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(Math.round(row.price / row.count)) }}</td>
                                    <td v-if="page.kind === 'my_orders'" nowrap><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(row.price * row.count) }}</td>
                                    <td v-if="page.kind === 'exchange'"><input v-model="counts[row.id]" type="text" inputmode="numeric" class="dbgl2 brd b small" style="width:45px;text-align:center" :placeholder="'1'" :aria-label="t('Количество')" :disabled="blocked"></td>
                                    <td nowrap><GameButton v-if="page.kind === 'buy'" small label="купить" :disabled="blocked" @press="ask(row, 'buy')" /><template v-else-if="page.kind === 'my_lot'"><a :href="row.editUrl" @click="follow($event, row.editUrl)">{{ t('Изменить') }}</a> <GameButton small label="отменить" :disabled="blocked" @press="ask(row, 'cancel')" /></template><GameButton v-else-if="page.kind === 'my_orders'" small label="отменить" :disabled="blocked" @press="ask(row, 'cancel')" /><GameButton v-else small label="продать" :disabled="blocked" @press="act(row.fulfillUrl, { count: Math.max(1, Math.min(row.count, Number.parseInt(counts[row.id], 10) || 1)) })" /></td>
                                </template>
                            </template>
                        </tr>
                        <tr v-if="!rows.length" class="bg_l"><td :colspan="headers.length" align="center" style="padding:8px">{{ t(page.kind === 'my_orders' ? 'У вас нет активных заявок.' : page.kind === 'claims' ? 'Нет товаров для получения' : page.kind === 'sale_proceeds' ? 'Нет выручки для получения' : 'Нет товаров') }}</td></tr>
                    </template>
                </template>
            </tbody></table>
            <p v-if="page.kind === 'my_orders'"><small>{{ t('При отмене заявки эскроу-монеты возвращаются. Комиссия 100 монет за создание заявки не возвращается.') }}</small></p>
        </template>
    </GameFrame>
    <GameModal v-if="confirmation" :title="t('Действие')" @close="confirmation = null"><p>{{ confirmation.text }}</p><GameButton :label="confirmation.label" :disabled="blocked" @press="confirm" /> <GameButton label="Отмена" @press="confirmation = null" /></GameModal>
</div></template>
