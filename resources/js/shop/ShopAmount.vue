<script setup>
import { computed, ref, watch } from 'vue';
import { t } from './display.js';

const props = defineProps({
    modelValue: { type: Number, required: true },
    max: { type: Number, required: true },
    disabled: Boolean,
});
const emit = defineEmits(['update:modelValue']);
const text = ref(String(props.modelValue));
const limit = computed(() => Math.max(1, props.max));

watch(() => props.modelValue, value => { text.value = String(value); });

function set(value) {
    const amount = Math.max(1, Math.min(limit.value, Number.parseInt(value, 10) || 1));
    text.value = String(amount);
    if (amount !== props.modelValue) emit('update:modelValue', amount);
}

function edit(event) {
    text.value = event.currentTarget.value.replace(/[^0-9]/g, '');
    if (text.value !== '') set(text.value);
    event.currentTarget.value = text.value;
}
</script>

<template>
    <span class="cart-amount-input-cont shop-amount">
        <span class="b-input"><span class="b-input__inner">
            <button type="button" class="arrow" :class="modelValue <= 1 ? 'left-disabled' : 'left'"
                    :disabled="disabled || modelValue <= 1" :aria-label="t('Уменьшить кол-во')" :title="t('Уменьшить кол-во')"
                    @click="set(modelValue - 1)"></button>
            <button type="button" class="arrow" :class="modelValue >= limit ? 'right-disabled' : 'right'"
                    :disabled="disabled || modelValue >= limit" :aria-label="t('Увеличить кол-во')" :title="t('Увеличить кол-во')"
                    @click="set(modelValue + 1)"></button>
            <input type="text" name="quantity" :value="text" class="cart_amount_sell_input"
                   inputmode="numeric" autocomplete="off" :aria-label="t('Количество')" :disabled="disabled"
                   @input="edit" @blur="set(text || modelValue)">
        </span></span>
    </span>
</template>
