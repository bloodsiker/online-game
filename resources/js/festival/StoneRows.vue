<script setup>
import { reactive, watch } from 'vue';
import { itemTooltip } from '../shop/display.js';
const props = defineProps({ page: Object, t: Function, blocked: Boolean, exchange: Boolean });
const emit = defineEmits(['act']);
const quantities = reactive({});
watch(() => props.page.rates, rates => { for (const rate of rates) quantities[rate.id] = rate.have; }, { immediate: true });
function sync(rate, value) {
    quantities[rate.id] = Math.min(rate.have, Math.max(rate.have > 0 ? 1 : 0, Number.parseInt(value, 10) || 0));
}
function openInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes');
}
</script>
<template><template v-for="rate in page.rates" :key="rate.id">
<table class="coll w100 p10h p6v brd2-all festival-row"><tbody><tr class="bg_l"><td><table class="festival-table"><tbody><tr>
<td><a class="upgrade-icon" :href="rate.infoUrl" :data-id="rate.id" @mouseenter="itemTooltip($event,true)" @mouseleave="itemTooltip($event,false)" @click="openInfo"><img :src="rate.image" :alt="rate.name"></a></td>
<td><b>{{ rate.name }}</b><br>{{ rate.points }} {{ t(exchange ? 'festival.coins_per_stone' : 'festival.points_per_stone') }}</td>
<td class="num">{{ t('festival.in_backpack') }}: <b>{{ rate.have }}</b></td>
<td class="num"><form method="post" :action="page.actions[exchange ? 'exchange' : 'deposit']" style="margin:0" @submit.prevent="emit('act', page.actions[exchange ? 'exchange' : 'deposit'], { share_item_id:rate.id, quantity:quantities[rate.id] })">
<div class="cart-amount-sell-price festival-counter"><span class="cart-amount-input-cont"><span class="b-input"><span class="b-input__inner">
<span class="arrow left" :class="{ 'left-disabled': quantities[rate.id] <= (rate.have > 0 ? 1 : 0) }" @click="!blocked && sync(rate, quantities[rate.id]-1)" :title="t('festival.decrease')"></span>
<span class="arrow right" :class="{ 'right-disabled': quantities[rate.id] >= rate.have }" @click="!blocked && sync(rate, quantities[rate.id]+1)" :title="t('festival.increase')"></span>
<input type="text" :data-min="rate.have > 0 ? 1 : 0" :data-max="rate.have" name="quantity" :value="quantities[rate.id]" class="cart_amount_sell_input count_sell" autocomplete="off" :readonly="rate.have < 1 || blocked" :aria-label="t('Количество')" @input="sync(rate,$event.target.value); $event.target.value = quantities[rate.id]" @blur="sync(rate,$event.target.value)" @keydown.up.prevent="!blocked && sync(rate,quantities[rate.id]+1)" @keydown.down.prevent="!blocked && sync(rate,quantities[rate.id]-1)">
</span></span></span></div>
<span class="butt1 pointer" :class="{ disabled: rate.have < 1 }"><span><input type="submit" class="grnn" :value="t(exchange ? 'festival.exchange' : 'festival.deposit')" :disabled="blocked || rate.have < 1"></span></span>
</form></td>
</tr></tbody></table></td></tr></tbody></table><div style="height:5px"></div>
</template></template>
