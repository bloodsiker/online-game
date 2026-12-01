<script setup>
import { ref, watch } from 'vue';
import ShopAmount from '../shop/ShopAmount.vue';
import { itemTooltip, money } from '../shop/display.js';

const props = defineProps({
    item: { type: Object, required: true },
    action: { type: String, required: true },
    buying: Boolean,
    busy: Boolean,
});
const emit = defineEmits(['trade']);
const quantity = ref(1);

watch(() => props.item.max, max => { quantity.value = Math.min(quantity.value, max); });

function openInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes,noopener');
}
</script>

<template>
    <tr><td>
        <form :action="action" method="post" @submit.prevent="!busy && item.canTrade && emit('trade', item.goodId, quantity)">
            <input type="hidden" name="trade_good_id" :value="item.goodId">
            <table class="coll w100 p10h p6v brd2-all trade-row"><tbody><tr class="bg_l">
                <td width="60">
                    <div class="relic-frame">
                        <a :href="item.infoUrl" :data-id="item.itemId" target="_blank" rel="noopener"
                           @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)" @click="openInfo">
                            <img class="relic-img" :src="item.image" :alt="item.name">
                        </a>
                    </div>
                </td>
                <td>
                    <div class="trade-item-title">
                        <a class="relic-name" :href="item.infoUrl" :data-id="item.itemId" :style="{ color: item.color }"
                           target="_blank" rel="noopener" @mouseenter="itemTooltip($event, true)"
                           @mouseleave="itemTooltip($event, false)" @click="openInfo">{{ item.name }}</a>
                    </div>
                    <div class="trade-item-detail">{{ item.detail }}</div>
                    <span class="relic-badge" :class="item.canTrade ? 'active' : 'inactive'">{{ item.badge }}</span>
                </td>
                <td align="center" width="140">
                    <div>За 1 шт.: <b>{{ money(item.price) }}</b> монет</div>
                    <div v-if="!buying">Опыт: <b>+{{ item.experience }}</b> за шт.</div>
                    <div>{{ buying ? 'В наличии:' : 'В рюкзаке:' }} <b class="redd">{{ item.available }}</b> шт.</div>
                </td>
                <td align="center" width="110">
                    <div class="cart-amount-sell-price" :class="{ disabled: !item.canTrade }">
                        <ShopAmount v-model="quantity" :max="item.max" :disabled="busy || !item.canTrade" />
                    </div>
                    <div>= <b class="redd trade-total">{{ money(item.price * quantity) }}</b> монет</div>
                </td>
                <td align="right" width="80">
                    <span class="butt1 pointer trade-action" :class="{ disabled: busy || !item.canTrade }"><span>
                        <input type="submit" :value="buying ? 'Купить' : 'Продать'" :disabled="busy || !item.canTrade">
                    </span></span>
                </td>
            </tr></tbody></table>
        </form>
    </td></tr>
    <tr><td class="trade-row-gap"></td></tr>
</template>
