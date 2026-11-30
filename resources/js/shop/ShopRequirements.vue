<script setup>
import { itemTooltip, t } from './display.js';
defineProps({ rows: { type: Array, required: true }, showOwned: Boolean });
</script>

<template>
    <div v-if="rows.length" class="shop-requirements">
        <span v-for="row in rows" :key="row.id" class="shop-requirement">
            <a :href="row.infoUrl" :data-id="row.id" :style="{ color: row.color }" target="_blank" rel="noopener"
               @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">
                <img v-if="row.image" :src="row.image" width="16" height="16" alt=""> {{ row.name }}
            </a>
            ×<b :class="row.availableQuantity == null ? '' : row.availableQuantity >= row.quantity ? 'req-enough' : 'req-short'">{{ row.quantity }}</b>
            <template v-if="showOwned && row.availableQuantity != null">
                / <span :title="t('В сумке')">{{ row.availableQuantity }}</span>
            </template>
        </span>
    </div>
</template>
