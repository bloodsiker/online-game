<script setup>
defineProps({ gift: { type: Object, required: true } });
</script>

<template>
    <span v-if="gift.image" class="holiday-icon"><img :src="gift.image" alt="" width="60" height="60"></span>
    <b>{{ gift.name }}</b>
</template>
