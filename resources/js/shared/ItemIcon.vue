<script setup>
import { itemTooltip } from '../shop/display.js';
import ItemSockets from './ItemSockets.vue';

defineProps({
    id: [Number, String],
    image: String,
    name: String,
    href: String,
    as: String,
    framed: { type: Boolean, default: true },
    tooltip: { type: Boolean, default: true },
    enhancements: Object,
});
function open(event) { if (!event.currentTarget.href) return; if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return; event.preventDefault(); window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes'); }
</script>

<template>
    <component :is="as || (href ? 'a' : 'span')" :href="href" :class="{ 'upgrade-icon': framed }" :data-id="id"
               @mouseenter="tooltip && itemTooltip($event, true)" @mouseleave="tooltip && itemTooltip($event, false)"
               @click="!as && href && open($event)">
        <slot name="image"><img :src="image" :alt="name || ''"></slot>
        <ItemSockets v-if="enhancements" :sockets="enhancements.socketIndicators" :runes="enhancements.runeIndicators" />
        <slot />
    </component>
</template>
