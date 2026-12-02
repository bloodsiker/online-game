<script setup>
import { t } from '../shop/display.js';
defineProps({ node: Object });
const emit = defineEmits(['catalog']);
</script>
<template><li>
    <a class="map-node" :class="{ 'map-node--current': node.isCurrent }" :href="node.url" target="_blank" :title="t(node.isCurrent ? 'Вы на этой карте' : 'Открыть карту для просмотра')">{{ node.name }}</a>{{ ' ' }}
    <button class="map-monsters-button" type="button" :title="t('Монстры карты')" :aria-label="`${t('Монстры карты')} ${node.name}`" :data-map-name="node.name" :data-monsters-url="node.monstersUrl" @click="emit('catalog', node, 'monsters')">⚔</button>{{ ' ' }}
    <button class="map-resources-button" type="button" :title="t('Ресурсы карты')" :aria-label="`${t('Ресурсы карты')} ${node.name}`" :data-map-name="node.name" :data-resources-url="node.resourcesUrl" @click="emit('catalog', node, 'resources')"><img src="/data/canvas/ui/mining.webp" alt=""></button>
    <ul v-if="node.children.length"><MapNode v-for="child in node.children" :key="child.id" :node="child" @catalog="(node, kind) => emit('catalog', node, kind)" /></ul>
</li></template>
