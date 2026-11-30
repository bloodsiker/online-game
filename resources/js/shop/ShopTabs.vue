<script setup>
defineProps({ tabs: { type: Array, required: true }, label: { type: String, required: true } });
const emit = defineEmits(['navigate']);

function follow(event, tab) {
    if (tab.exit || tab.external || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    emit('navigate', tab.url);
}
</script>

<template>
    <nav v-if="tabs.length" class="shop-tabs" :aria-label="label">
        <a v-for="tab in tabs" :key="tab.url" :href="tab.url" :aria-current="tab.active ? 'page' : undefined"
           :class="{ 'is-active': tab.active, 'shop-tab-exit': tab.exit }" @click="follow($event, tab)">
            <span>{{ tab.label }}</span>
        </a>
    </nav>
</template>
