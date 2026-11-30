<script setup>
import ShopAmount from './ShopAmount.vue';
import ShopCost from './ShopCost.vue';
import ShopPanel from './ShopPanel.vue';
import ShopRequirements from './ShopRequirements.vue';
import { itemTooltip, t } from './display.js';

defineProps({
    page: { type: Object, required: true },
    drafts: { type: Object, required: true },
    selling: Boolean,
    busy: Boolean,
});
const emit = defineEmits(['quantity', 'action']);
</script>

<template>
    <ShopPanel :title="t(selling ? 'Корзина на продажу' : 'Ваша корзина')">
        <form method="post" :action="page.routes.checkout" @submit.prevent="emit('action', page.routes.checkout, null, true)">
            <table v-if="page.cart.lines.length" class="shop-cart-lines" cellspacing="0" cellpadding="0">
                <tbody>
                    <tr v-for="line in page.cart.lines" :key="line.key" class="bg_l">
                        <td>
                            <a :href="line.infoUrl" :style="{ color: line.color }" :data-id="line.itemId"
                               target="_blank" rel="noopener" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ line.name }}</a>
                        </td>
                        <td class="shop-cart-price">
                            <ShopCost :coins="line.linePrice" :diamonds="line.lineDiamond" />
                            <ShopRequirements :rows="line.requirements ?? []" />
                        </td>
                        <td class="shop-cart-quantity">
                            <ShopAmount :model-value="drafts[line.key] ?? line.quantity" :max="line.max"
                                        :disabled="busy" @update:model-value="emit('quantity', line, $event)" />
                        </td>
                        <td class="shop-cart-remove">
                            <button type="button" :disabled="busy" :title="t('Убрать из корзины')"
                                    :aria-label="t('Убрать из корзины') + ' — ' + line.name"
                                    @click="emit('action', line.deleteUrl)">
                                <img :src="'/img/icon/tbl-shp_x.gif'" width="11" height="13" alt="">
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-else class="shop-empty"><b>{{ t('Корзина пуста!') }}</b></p>

            <table class="shop-cart-totals" cellspacing="0" cellpadding="0">
                <tbody>
                    <tr v-if="page.cart.lines.length">
                        <th scope="row">{{ t(selling ? 'Вы получите:' : 'На общую сумму:') }}</th>
                        <td>
                            <ShopCost :coins="page.cart.totalPrice" :diamonds="page.cart.totalDiamond" />
                            <ShopRequirements :rows="page.cart.requirements ?? []" show-owned />
                        </td>
                    </tr>
                    <tr class="bg_l">
                        <th scope="row">{{ t('У Вас денег:') }}</th>
                        <td><ShopCost :coins="page.money" :diamonds="page.diamonds" show-zero /></td>
                    </tr>
                </tbody>
            </table>
            <div v-if="page.cart.lines.length" class="shop-cart-actions">
                <b class="butt1 pointer"><b>
                    <input type="submit" :value="t(selling ? 'Продать товар' : 'Оплатить товар')" class="grnn" :disabled="busy">
                </b></b>
                <b class="butt1 pointer"><b>
                    <input type="button" :value="t('Очистить корзину')" class="redd" :disabled="busy" @click="emit('action', page.routes.clear)">
                </b></b>
            </div>
            <p v-if="page.cart.discount > 0" class="shop-note bg_l">{{ t('Скидка Городской стражи:') }} {{ page.cart.discount }}%</p>
            <p v-if="page.description" class="shop-note bg_l">{{ page.description }}</p>
        </form>
    </ShopPanel>
</template>
