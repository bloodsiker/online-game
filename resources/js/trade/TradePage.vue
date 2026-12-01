<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { money, t } from '../shop/display.js';
import TradeItemRow from './TradeItemRow.vue';

const props = defineProps({
    initialPage: { type: Object, required: true },
    initialNotice: Object,
    tabAssets: { type: String, required: true },
});
const page = shallowRef(props.initialPage);
const notice = ref(props.initialNotice ?? {});
const busy = ref(false);
const pendingTrade = shallowRef(null);
const needsRefresh = ref(false);
const buying = computed(() => page.value.tab === 'purchase');
const tradeBlocked = computed(() => busy.value || pendingTrade.value !== null || needsRefresh.value);
const labels = { purchase: 'Купить товар', sale: 'Продать товар' };
const jsonHeaders = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
let shownUrl = window.location.href;
let historyUrl = null;

function errorMessage(data, fallback) {
    return Object.values(data?.errors ?? {}).flat()[0] || data?.message || t(fallback);
}

async function read(url) {
    const response = await fetch(url, {
        headers: jsonHeaders, credentials: 'same-origin', cache: 'no-store', redirect: 'error',
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) throw new Error(errorMessage(data, 'Не удалось обновить торговлю.'));

    window.hideItemTooltip?.();
    window.itemTooltip = data.tooltips;
    page.value = data;
    needsRefresh.value = false;
}

async function run(operation) {
    busy.value = true;
    try {
        await operation();
    } catch (error) {
        notice.value = { message: error.message, error: true };
    } finally {
        busy.value = false;
        if (historyUrl !== null) {
            const url = historyUrl;
            historyUrl = null;
            navigate(url, false);
        }
    }
}

function navigate(url, push = true) {
    if (busy.value) {
        if (!push) historyUrl = url;
        return;
    }

    const target = new URL(url, window.location.href).href;
    if (target === shownUrl && !needsRefresh.value) return;

    run(async () => {
        try {
            await read(target);
        } catch {
            if (!push) window.history.replaceState(null, '', shownUrl);
            throw new Error(t('Не удалось обновить торговлю.'));
        }
        shownUrl = target;
        if (push) window.history.pushState(null, '', shownUrl);
        if (!pendingTrade.value) notice.value = {};
    });
}

function follow(event, url) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    navigate(url);
}

function updateWallet(amount) {
    try {
        window.top.sendToFrame?.('character-frame', { money: amount }, window.location.origin);
    } catch {
        // Страницу торговли можно открыть отдельно от игры.
    }
}

async function refreshAfterTrade() {
    needsRefresh.value = true;
    try {
        await read(shownUrl);
    } catch {
        // При подтверждённой сделке повторяем только чтение состояния.
    }
}

function sendTrade() {
    if (busy.value || !pendingTrade.value) return;

    run(async () => {
        const { url, body } = pendingTrade.value;
        const response = await window.GameActionRequest.request(url, {
            method: 'POST',
            refreshWhenIdle: true,
            headers: { ...jsonHeaders, 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        }).catch(() => null);
        const result = await response?.json().catch(() => null);

        if (response?.ok && typeof result?.money === 'number') {
            pendingTrade.value = null;
            page.value = { ...page.value, money: result.money };
            updateWallet(result.money);
            notice.value = { message: result.message };
            await refreshAfterTrade();
        } else if (response?.status >= 400 && response.status < 500 && response.status !== 408) {
            pendingTrade.value = null;
            if (response.status === 422) await refreshAfterTrade();
            throw new Error(errorMessage(result, 'Не удалось выполнить действие.'));
        } else {
            throw new Error(t('Не удалось подтвердить результат сделки.'));
        }
    });
}

function startTrade(url, data) {
    if (tradeBlocked.value) return;

    pendingTrade.value = {
        url,
        body: { ...data, tab: page.value.tab, request_key: window.crypto.randomUUID() },
    };
    sendTrade();
}

function onPopState() {
    navigate(window.location.href, false);
}

onMounted(() => window.addEventListener('popstate', onPopState));
onBeforeUnmount(() => window.removeEventListener('popstate', onPopState));
</script>

<template>
    <table class="trade-tabs" border="0" cellspacing="0" cellpadding="0" width="100%">
        <tbody><tr height="21">
            <template v-for="(url, tab) in page.tabs" :key="tab">
                <td class="trade-tab-edge"><img :src="`${tabAssets}/btn-left${page.tab === tab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
                <td class="trade-tab-title" :style="{ backgroundImage: `url('${tabAssets}/btn-cent${page.tab === tab ? 2 : 1}.gif')` }">
                    <a :href="url" :class="page.tab === tab ? 'btn_2' : 'btn_1'" :aria-current="page.tab === tab ? 'page' : undefined"
                       @click="follow($event, url)">{{ labels[tab] }}</a>
                </td>
                <td class="trade-tab-edge"><img :src="`${tabAssets}/btn-right${page.tab === tab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
            </template>
            <td class="trade-tab-spacer"></td>
            <td class="trade-tab-edge"><img :src="`${tabAssets}/btn-left1.gif`" width="19" height="21" alt=""></td>
            <td class="trade-tab-title" :style="{ backgroundImage: `url('${tabAssets}/btn-cent1.gif')` }"><a :href="page.exitUrl" class="btn_1">Выход</a></td>
            <td class="trade-tab-edge"><img :src="`${tabAssets}/btn-right1.gif`" width="19" height="21" alt=""></td>
        </tr></tbody>
    </table>
    <table class="trade-frame" width="100%" border="0" cellspacing="0" cellpadding="0">
        <tbody>
        <tr height="22"><td width="20" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt"></td><td width="20" class="tbl-shp-sml rt"><b></b></td></tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg trade-content" valign="top">
                <table class="coll w100 p10h p2v brd2-all trade-summary"><tbody><tr class="bg_l">
                    <td>
                        <b>Навык Вольный торг:</b> <b class="redd">{{ page.level }}</b>
                        <div class="rep-progress-bar rep-progress-bar--trade" role="progressbar" aria-label="Прогресс навыка Вольный торг"
                             aria-valuemin="0" aria-valuemax="100" :aria-valuenow="page.skillProgress" :title="page.skillProgressTitle">
                            <div class="rep-progress-bar__bg">
                                <div class="rep-progress-bar__fill" :style="{ width: page.skillProgress + '%' }"></div>
                            </div>
                            <div class="rep-progress-bar__border">
                                <div class="rep-progress-bar__border-left"></div>
                                <div class="rep-progress-bar__border-right"></div>
                                <div class="rep-progress-bar__border-center"></div>
                            </div>
                            <div class="rep-progress-bar__text">{{ page.skillProgress }}%</div>
                        </div>
                        <span class="trade-cargo">Груз: <b class="redd">{{ page.cargoCount }}/{{ page.capacity }}</b></span>
                    </td>
                    <td align="right">Монеты: <b>{{ money(page.money) }}</b></td>
                </tr></tbody></table>
                <p v-if="notice.message" class="trade-message" :class="{ redd: notice.error }" :role="notice.error ? 'alert' : 'status'">{{ notice.message }}</p>
                <p v-if="(needsRefresh || pendingTrade) && !busy" class="trade-message">
                    <span class="butt1 pointer"><span>
                        <input v-if="pendingTrade" type="button" :value="t('Повторить')" @click="sendTrade">
                        <input v-else type="button" :value="t('Обновить')" @click="run(refreshAfterTrade)">
                    </span></span>
                </p>
                <div v-if="!page.licensed" :aria-busy="busy">
                    <table class="coll w100 p10h p6v brd2-all trade-license"><tbody><tr class="bg_l">
                        <td>Для покупки и продажи этому торговцу требуется постоянная лицензия.<br>Стоимость: <b>{{ money(page.licensePrice) }}</b> монет.</td>
                        <td align="right">
                            <form :action="page.licenseUrl" method="post" @submit.prevent="startTrade(page.licenseUrl, { quantity: 1 })">
                                <span class="butt1 pointer"><span>
                                    <input type="submit" value="Купить лицензию" :disabled="tradeBlocked || page.money < page.licensePrice">
                                </span></span>
                            </form>
                        </td>
                    </tr></tbody></table>
                </div>
                <h3 class="trade-heading">{{ buying ? 'Купить товары' : 'Продать груз' }}</h3>
                <table class="w100 trade-list" border="0" cellspacing="0" cellpadding="0" :data-trade-section="page.tab" :aria-busy="busy">
                    <tbody :key="page.tab">
                        <TradeItemRow v-for="item in page.items" :key="item.goodId" :item="item" :action="page.actionUrl"
                                      :buying="buying" :busy="tradeBlocked"
                                      @trade="(goodId, quantity) => startTrade(page.actionUrl, { trade_good_id: goodId, quantity })" />
                        <tr v-if="!page.items.length">
                            <td class="trade-empty">{{ buying ? 'Товары пока недоступны.' : 'В рюкзаке нет товаров, которые принимает этот торговец.' }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18"><td width="20" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb">&nbsp;</td><td width="20" class="tbl-shp-sml rb"><b></b></td></tr>
        </tbody>
    </table>
</template>
