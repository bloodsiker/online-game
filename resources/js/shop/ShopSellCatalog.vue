<script setup>
import { computed, nextTick, ref, shallowRef } from 'vue';
import ShopAmount from './ShopAmount.vue';
import ItemIcon from '../shared/ItemIcon.vue';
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
    quantity.value = item.left;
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
                <ItemIcon as="button" type="button" class="shop-item-frame" :aria-label="item.name"
                          :id="item.itemId" :image="item.image" :framed="false" :disabled="busy"
                          :enhancements="page.tooltips?.[item.itemId]" @click="choose(item)">
                    <span v-if="item.left > 1" class="bpdig">{{ item.left }}</span>
                </ItemIcon>
            </li>
        </ul>
        <p v-else class="shop-empty">{{ t(search ? 'Ничего не найдено.' : 'Нет предметов, которые можно продать в магазин.') }}</p>
    </ShopPanel>

    <dialog ref="dialog" class="shop-sell-dialog" aria-labelledby="shop-sell-title" @close="selected = null" @click.self="dialog.close()">
        <form v-if="selected" method="post" :action="page.routes.add" autocomplete="off" @submit.prevent="add">
            <div class="popup_global_container">
                <div class="popup-top-left"><div class="popup-top-right"><div class="popup-top-center">
                    <div class="popup_global_title" id="shop-sell-title">{{ t('Продажа предмета') }}</div>
                </div></div><button type="button" class="popup_global_close_btn" :aria-label="t('Закрыть')" @click="dialog.close()"></button></div>
                <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content">
                    <div class="sell-dialog__question redd">{{ t('Сколько штук добавить в корзину на продажу?') }}</div>
                    <div class="sell-dialog__item">
                        <ItemIcon class="sell-dialog__frame" :image="selected.image" :name="selected.name"
                                  :framed="false" :tooltip="false" :enhancements="page.tooltips?.[selected.itemId]" />
                        <div>
                            <div class="sell-dialog__name" :style="{ color: selected.color }">{{ selected.name }}</div>
                            <div>{{ t('Цена за 1 шт:') }} <b>{{ selected.sellPrice.toLocaleString('ru-RU') }}</b> <img class="coin-icon" src="/img/icon/m_game.gif" width="11" height="11" alt="Монеты"></div>
                        </div>
                    </div>
                    <div v-if="selected.left > 1" class="sell-dialog__qty">
                        <b>{{ t('Количество:') }}</b>
                        <ShopAmount v-model="quantity" :max="selected.left" />
                        <span>{{ t('из') }} {{ selected.left }}</span>
                        <b class="butt1 pointer"><b><input type="button" :value="t('Все')" class="redd" style="width:60px" @click="quantity = selected.left"></b></b>
                    </div>
                    <div class="sell-dialog__total">{{ t('Вы получите:') }} <b class="redd">{{ (selected.sellPrice * quantity).toLocaleString('ru-RU') }}</b> <img class="coin-icon" src="/img/icon/m_game.gif" width="11" height="11" alt="Монеты"></div>
                    <div class="sell-dialog__actions">
                        <b class="butt1 pointer"><b><input type="submit" :value="t('В корзину')" class="redd" style="width:100px" :disabled="busy"></b></b>
                        <b class="butt1 pointer"><b><input type="button" :value="t('Отмена')" class="redd" style="width:100px" @click="dialog.close()"></b></b>
                    </div>
                </div></div></div>
                <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
            </div>
        </form>
    </dialog>
</template>
