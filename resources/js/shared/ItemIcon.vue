<script setup>
import { itemTooltip } from '../shop/display.js';
defineProps({ id: [Number, String], image: String, name: String, href: String, framed: { type: Boolean, default: true } });
function open(event) { if (!event.currentTarget.href) return; if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return; event.preventDefault(); window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes'); }
</script>
<template><component :is="href ? 'a' : 'span'" :href="href" :class="{ 'upgrade-icon': framed }" :data-id="id" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)" @click="href && open($event)"><img :src="image" :alt="name || ''"></component></template>
