<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, shallowRef } from 'vue';
import ShopCart from './ShopCart.vue';
import ShopFilters from './ShopFilters.vue';
import ShopPanel from './ShopPanel.vue';
import ShopProduct from './ShopProduct.vue';
import ShopSellCatalog from './ShopSellCatalog.vue';
import ShopTabs from './ShopTabs.vue';
import { t } from './display.js';

const props = defineProps({ initialPage: { type: Object, required: true }, initialError: String });
const page = shallowRef(props.initialPage);
const selling = computed(() => page.value.kind === 'sell');
const busy = ref(false);
const needsRefresh = ref(false);
const drafts = reactive({});
const notice = ref(props.initialError || props.initialPage.notice || '');
const isError = ref(Boolean(props.initialError || props.initialPage.noticeError));
let currentUrl = window.location.href;
let pendingNavigation;

window.itemTooltip = page.value.tooltips;

function showNotice(message, error = false) {
    isError.value = error;
    notice.value = message;
}

async function responseData(response) {
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        const errors = Object.values(data?.errors ?? {}).flat();
        throw new Error(errors[0] || data?.message || t('Не удалось выполнить действие.'));
    }
    return data;
}

async function send(url, body) {
    return responseData(await window.GameActionRequest.request(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(body ?? {}),
    }));
}

function patchRequirements(rows, totals) {
    if (!totals) return rows;
    return rows.map(row => ({ ...row, quantity: totals[row.id] ?? row.quantity }));
}

const queue = window.createShopCartQuantityQueue({
    async send(id, quantity) {
        const field = selling.value ? 'item_id' : 'shop_item_id';
        return { result: await send(page.value.routes.update, { [field]: id, quantity }), requested: quantity };
    },
    onSaved(id, { result, requested }) {
        const cart = page.value.cart;
        page.value = { ...page.value, cart: result.cart ?? {
            ...cart,
            lines: cart.lines.map(line => line.key === id ? {
                ...line,
                quantity: result.quantity,
                linePrice: result.line_price,
                lineDiamond: result.line_diamond ?? line.lineDiamond,
                requirements: patchRequirements(line.requirements ?? [], result.line_requirements),
            } : line),
            totalPrice: result.total_price,
            totalDiamond: result.total_diamond ?? cart.totalDiamond,
            requirements: patchRequirements(cart.requirements ?? [], result.total_requirements),
        } };
        if (drafts[id] === requested) delete drafts[id];
        if (notice.value && isError.value) showNotice('');
    },
    onError(error) { showNotice(error.message, true); },
});

function updateQuantity(line, quantity) {
    if (busy.value || needsRefresh.value) return;
    drafts[line.key] = quantity;
    queue.set(line.key, quantity);
}

async function read(url) {
    const next = await responseData(await fetch(url, {
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    }));
    window.hideItemTooltip?.();
    window.itemTooltip = next.tooltips;
    page.value = next;
    for (const key of Object.keys(drafts)) delete drafts[key];
    needsRefresh.value = false;
}

async function run(operation) {
    busy.value = true;
    try {
        await operation();
    } catch (error) {
        showNotice(error.message, true);
    } finally {
        busy.value = false;
        if (pendingNavigation) {
            const url = pendingNavigation;
            pendingNavigation = undefined;
            navigate(url, false);
        }
    }
}

function navigate(url, push = true) {
    if (busy.value) {
        if (!push) pendingNavigation = url;
        return;
    }

    run(async () => {
        await queue.flush();
        await read(url);
        currentUrl = new URL(url, window.location.href).href;
        if (push && currentUrl !== window.location.href) window.history.pushState(null, '', currentUrl);
        showNotice('');
    });
}

function add(itemId, quantity) {
    const field = selling.value ? 'item_id' : 'shop_item_id';
    mutate(page.value.routes.add, { [field]: itemId, quantity }, false, selling.value);
}

function mutate(url, body, checkout = false, silentSuccess = false) {
    if (busy.value || needsRefresh.value) return;
    run(async () => {
        await queue.flush();
        const result = await send(url, body);
        try {
            await read(currentUrl);
        } catch (error) {
            needsRefresh.value = true;
            throw error;
        }
        showNotice(silentSuccess ? '' : (result.message || (checkout ? t('Товары куплены.') : '')));
        if (checkout) {
            window.parent.sendToFrame?.('character-frame', {
                money: page.value.money,
                diamond: page.value.diamonds,
            }, window.location.origin);
        }
    });
}

function onPopState() {
    navigate(window.location.href, false);
}

onMounted(() => window.addEventListener('popstate', onPopState));
onBeforeUnmount(() => window.removeEventListener('popstate', onPopState));
</script>

<template>
    <div class="shop-page" :class="{ 'shop-page--barter': page.kind === 'barter_shop', 'shop-page--sell': selling }" :aria-busy="busy">
        <ShopTabs :tabs="page.navigation ?? []" :label="t('Магазин')" @navigate="navigate" />
        <ShopTabs :tabs="page.categories ?? []" :label="t('Категории')" @navigate="navigate" />
        <p v-if="page.reputation != null" class="shop-note bg_l"><b>{{ page.name }}</b> · {{ t('Репутация') }} {{ page.reputation }}</p>
        <div class="shop-layout">
            <ShopSellCatalog v-if="selling" :page="page" :drafts="drafts" :busy="busy || needsRefresh" @add="add" />
            <div v-else class="shop-catalog">
                <ShopProduct v-for="offer in page.items" :key="offer.shopItemId" :offer="offer" :action="page.routes.add"
                             :busy="busy || needsRefresh" @add="add" />
                <p v-if="!page.items.length" class="shop-empty">
                    <b>{{ t(page.filter?.total > 0 ? 'По выбранным фильтрам ничего не найдено.' : 'В этой категории товаров нет!') }}</b>
                </p>
            </div>

            <aside class="shop-sidebar">
                <ShopCart :page="page" :drafts="drafts" :selling="selling" :busy="busy || needsRefresh"
                          @quantity="updateQuantity" @action="mutate" />
                <div v-if="notice || needsRefresh" class="shop-status" :class="{ 'is-error': isError }" role="status">
                    {{ notice }}
                    <button v-if="needsRefresh" type="button" :disabled="busy" @click="navigate(currentUrl, false)">{{ t('Обновить') }}</button>
                </div>
                <ShopFilters v-if="page.filter" :filter="page.filter" :category-id="page.categoryId"
                             :url="page.url" :busy="busy || needsRefresh" @navigate="navigate" />
            </aside>
        </div>
    </div>
</template>
