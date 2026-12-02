<script setup>
import { computed, reactive } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import GameTabs from '../shared/GameTabs.vue';
import GameFrame from '../shared/GameFrame.vue';
import ShopAmount from '../shop/ShopAmount.vue';
import { money, itemTooltip } from '../shop/display.js';

const props = defineProps({ initialPage: { type: Object, required: true }, initialMessage: String });
const selected = reactive({});
const counts = reactive(Object.fromEntries(props.initialPage.items.map(item => [item.key, item.count])));
const { page, busy, stale, message, failed, notice, follow, mutate, refresh } = useGamePage(props.initialPage, {
    valid: data => ['put', 'take', 'logs'].includes(data?.mode) && Array.isArray(data.items),
    fallback: props.initialPage.labels['Не удалось обновить хранилище.'],
    applied(next) {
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

function transfer() {
    if (blocked.value) return;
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
                <td v-if="page.mode === 'logs'" align="right"><b>{{ t('Хранилище:') }}</b> {{ page.structureName }}</td>
                <td v-else align="right" nowrap><b>{{ t(page.clan ? 'Вместимость хранилища:' : 'Вместимость:') }}</b> <b class="redd">{{ page.used }}/{{ page.capacity }}</b></td>
            </tr></tbody></table>
            <div v-if="message || (stale && !busy)" class="warehouse-notice" :class="{ 'warehouse-notice--error': failed }" role="status">
                {{ message }} <b v-if="stale && !busy" class="butt2 pointer"><b><input type="button" :value="t('Обновить')" :disabled="busy" @click="refresh"></b></b>
            </div>
            <br>
            <form v-if="page.mode !== 'logs'" :action="page.actionUrl" method="post" @submit.prevent="transfer">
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
                                    <td class="warehouse-icon-cell"><div class="warehouse-icon" :data-id="item.itemId" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"><img :src="item.image" :alt="item.name" width="60" height="60"></div></td>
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
    </div>
</template>
