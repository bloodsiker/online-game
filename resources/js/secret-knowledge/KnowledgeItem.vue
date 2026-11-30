<script setup>
defineProps({
    item: { type: Object, required: true },
});

function showTooltip(event, mode) {
    if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, mode);
}

function openItem(event) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=700,resizable=yes,scrollbars=yes');
}
</script>

<template>
    <div class="knowledge-card__operand">
        <a class="upgrade-icon" :href="item.url" :data-id="item.id"
           @mouseenter="showTooltip($event, 2)" @mouseleave="showTooltip($event, 0)" @click="openItem">
            <img :src="item.image" :alt="item.name">
        </a>
        <slot />
    </div>
</template>
