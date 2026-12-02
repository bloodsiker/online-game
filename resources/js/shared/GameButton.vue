<script setup>
import { t } from '../shop/display.js';
defineProps({ label: String, type: { type: String, default: 'button' }, disabled: Boolean, small: Boolean, color: { type: String, default: 'grnn' } });
defineEmits(['press']);
</script>
<template><b :class="[small ? 'butt2' : 'butt1', 'pointer', { disabled }]"><b><input :type="type" :value="t(label)" :disabled="disabled" :class="color" @click="$emit('press', $event)"></b></b></template>
