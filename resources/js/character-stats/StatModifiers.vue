<script setup>
defineProps({ modifiers: { type: Array, required: true } });
</script>

<template>
    <template v-for="modifier in modifiers" :key="modifier.kind">
        {{ ' ' }}<span class="char-stat-modifier" :class="`char-stat-modifier--${modifier.kind}`"
                      :title="modifier.title">{{ modifier.text }}</span>
    </template>
</template>
