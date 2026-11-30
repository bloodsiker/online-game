<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    item: { type: Object, required: true },
    labels: { type: Object, required: true },
    actionLabel: { type: String, required: true },
    busy: Boolean,
});
const emit = defineEmits(['move']);
const quantity = ref(props.item.count);
const validQuantity = computed(() => {
    const amount = Number.parseInt(quantity.value, 10) || 1;
    return Math.max(1, Math.min(amount, props.item.count));
});

watch(() => props.item.count, count => { quantity.value = count; });

function adjustQuantity(step) {
    quantity.value = validQuantity.value + step;
}

function move() {
    quantity.value = validQuantity.value;
    emit('move', quantity.value);
}

function showTooltip(event, show) {
    // The legacy tooltip script declares a global lexical binding.
    if (typeof showItemInfo === 'function') {
        showItemInfo(event.currentTarget, event, show ? 2 : 0);
    }
}
</script>

<template>
    <li class="item-container__item">
        <a class="item-container__picture" :href="item.infoUrl" target="_blank" rel="noopener"
           :data-id="item.id" @mouseenter="showTooltip($event, true)" @mouseleave="showTooltip($event, false)">
            <img :src="item.image" :alt="item.name">
        </a>
        <span class="item-container__name">{{ item.name }}<template v-if="item.count > 1"> ×{{ item.count }}</template></span>

        <form class="item-container__actions" :action="item.actionUrl" method="post" @submit.prevent="move">
            <span v-if="item.count > 1" class="cart-amount-input-cont">
                <span class="b-input">
                    <span class="b-input__inner">
                        <button type="button" class="arrow" :class="busy || validQuantity <= 1 ? 'left-disabled' : 'left'"
                                :title="labels.decrease" :aria-label="labels.decrease" :disabled="busy || validQuantity <= 1"
                                @click="adjustQuantity(-1)"></button>
                        <button type="button" class="arrow" :class="busy || validQuantity >= item.count ? 'right-disabled' : 'right'"
                                :title="labels.increase" :aria-label="labels.increase" :disabled="busy || validQuantity >= item.count"
                                @click="adjustQuantity(1)"></button>
                        <input v-model="quantity" type="text" name="quantity" class="cart_amount_sell_input" inputmode="numeric"
                               autocomplete="off" :aria-label="item.quantityLabel" :disabled="busy" required
                               @blur="quantity = validQuantity">
                    </span>
                </span>
            </span>
            <b class="butt2 pointer"><b><button class="butt2" type="submit" :disabled="busy">{{ actionLabel }}</button></b></b>
        </form>
    </li>
</template>
