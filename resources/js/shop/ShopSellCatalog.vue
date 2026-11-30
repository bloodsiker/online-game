<script setup>
import { computed, nextTick, ref, shallowRef } from 'vue';
import ShopAmount from './ShopAmount.vue';
import ShopCost from './ShopCost.vue';
import ShopPanel from './ShopPanel.vue';
import { itemTooltip, t } from './display.js';

const { page, drafts, busy } = defineProps({
    page: { type: Object, required: true },
    drafts: { type: Object, required: true },
    busy: Boolean,
});
const emit = defineEmits(['add']);
const search = ref('');
const selected = shallowRef(null);
const quantity = ref(1);
const dialog = ref(null);
const cartByItem = computed(() => Object.fromEntries(page.cart.lines.map(line => [line.key, drafts[line.key] ?? line.quantity])));
const availableItems = computed(() => page.items.map(item => ({ ...item, left: item.count - (cartByItem.value[item.itemId] ?? 0) }))
    .filter(item => item.left > 0 && item.name.toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase())));

async function choose(item) {
    selected.value = item;
    quantity.value = 1;
    window.hideItemTooltip?.();
    await nextTick();
    dialog.value.showModal();
    dialog.value.querySelector('input[name="quantity"]')?.select();
}

function add() {
    if (busy || !selected.value) return;
    emit('add', selected.value.itemId, quantity.value);
    dialog.value.close();
}
</script>

<template>
    <ShopPanel>
        <div class="shop-sell-summary bg_l">
            <b>{{ t('Рюкзак:') }} {{ page.bag.used }}/{{ page.bag.capacity }}</b>
            <ShopCost :coins="page.money" :diamonds="page.diamonds" show-zero />
        </div>
        <search class="shop-sell-search">
            <input v-model="search" type="search" :placeholder="t('Поиск по названию')" :aria-label="t('Поиск по названию')"
                   @input="itemTooltip($event, false)">
        </search>
        <p class="shop-empty">{{ t('Нажмите на предмет, чтобы добавить его в корзину на продажу') }}</p>
        <ul v-if="availableItems.length" class="shop-sell-grid" role="list">
            <li v-for="item in availableItems" :key="item.itemId">
                <button type="button" class="shop-item-frame" :aria-label="item.name" :data-id="item.itemId" :disabled="busy"
                        @click="choose(item)" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">
                    <img :src="item.image" alt="">
                    <span v-if="item.left > 1" class="bpdig">{{ item.left }}</span>
                </button>
            </li>
        </ul>
        <p v-else class="shop-empty">{{ t(search ? 'Ничего не найдено.' : 'Нет предметов, которые можно продать в магазин.') }}</p>
    </ShopPanel>

    <dialog ref="dialog" class="shop-sell-dialog" aria-labelledby="shop-sell-title" @close="selected = null">
        <ShopPanel v-if="selected" :title="t('Продать товар')">
            <form method="post" :action="page.routes.add" @submit.prevent="add">
                <p id="shop-sell-title" :style="{ color: selected.color }"><b>{{ selected.name }}</b></p>
                <a class="shop-item-frame" :href="selected.infoUrl" target="_blank" rel="noopener">
                    <img :src="selected.image" alt="">
                </a>
                <div class="shop-sell-dialog-qty">
                    <ShopAmount v-model="quantity" :max="selected.left" />
                    <button type="button" @click="quantity = selected.left">{{ t('Всё') }} ({{ selected.left }})</button>
                </div>
                <ShopCost :coins="selected.sellPrice * quantity" />
                <div class="shop-cart-actions">
                    <b class="butt1 pointer"><b><input type="submit" :value="t('В корзину')" :disabled="busy"></b></b>
                    <b class="butt1 pointer"><b><input type="button" :value="t('Отменить')" @click="dialog.close()"></b></b>
                </div>
            </form>
        </ShopPanel>
    </dialog>
</template>
