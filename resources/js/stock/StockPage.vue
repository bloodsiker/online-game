<script setup>
import StockContent from './StockContent.vue';

const props = defineProps({ initialPage: { type: Object, required: true } });
window.itemTooltip = props.initialPage.tooltips;
</script>

<template><div class="stock-standalone"><StockContent :stock="initialPage.stock" /></div></template>

<style>.stock-standalone { padding:10px 6px; }</style>
