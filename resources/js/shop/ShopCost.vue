<script setup>
import { money, t } from './display.js';

defineProps({
    coins: { type: [Number, String], default: 0 },
    diamonds: { type: [Number, String], default: 0 },
    basePrice: { type: Number, default: 0 },
    showZero: Boolean,
});
</script>

<template>
    <span class="shop-cost">
        <span v-if="showZero || (coins && coins !== '0')" :title="t('Монеты')">
            <img :src="'/img/icon/m_game.gif'" width="11" height="11" alt=""> {{ money(coins) }}
            <s v-if="basePrice > coins" :title="t('Цена без скидки Городской стражи')">{{ money(basePrice) }}</s>
        </span>
        <span v-if="showZero || (diamonds && diamonds !== '0')" :title="t('Бриллианты')">
            <img :src="'/img/icon/m_dmd.gif'" width="11" height="11" alt=""> {{ money(diamonds) }}
        </span>
    </span>
</template>
