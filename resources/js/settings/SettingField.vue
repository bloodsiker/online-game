<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    labelFor: { type: String, default: '' },
    label: { type: String, default: '' },
    hint: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const root = ref(null);
const tooltip = ref(null);
const visible = ref(false);
const position = ref({ left: '0px', top: '0px' });

function place(x, y) {
    const margin = 10;
    const width = tooltip.value?.offsetWidth || 350;
    const height = tooltip.value?.offsetHeight || 40;
    const left = x + width + margin > window.innerWidth ? x - width - margin : x + margin;
    const top = y + height + margin > window.innerHeight ? y - height - margin : y + margin;
    position.value = {
        left: `${Math.max(margin, Math.min(left, window.innerWidth - width - margin))}px`,
        top: `${Math.max(margin, Math.min(top, window.innerHeight - height - margin))}px`,
    };
}

function showAt(x, y) {
    if (!props.hint) return;
    visible.value = true;
    nextTick(() => place(x, y));
}

function mouseenter(event) {
    showAt(event.clientX, event.clientY);
}

function mousemove(event) {
    if (visible.value) place(event.clientX, event.clientY);
}

function focusin() {
    const rect = root.value?.getBoundingClientRect();
    if (rect) showAt(rect.left, rect.bottom);
}

function hide() {
    visible.value = false;
}

function focusout(event) {
    if (!root.value?.contains(event.relatedTarget)) hide();
}

function onKeydown(event) {
    if (event.key === 'Escape') hide();
}

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    document.addEventListener('scroll', hide, true);
    window.addEventListener('resize', hide);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    document.removeEventListener('scroll', hide, true);
    window.removeEventListener('resize', hide);
});
</script>

<template>
    <div ref="root" class="game-settings-control" :class="{ 'game-settings-control--disabled': disabled }"
         @mouseenter="mouseenter" @mousemove="mousemove" @mouseleave="hide" @focusin="focusin" @focusout="focusout">
        <label v-if="label" :for="labelFor || undefined">{{ label }}</label>
        <slot />
        <div v-if="visible && hint" ref="tooltip" class="game-settings-tooltip" :style="position" role="tooltip">{{ hint }}</div>
    </div>
</template>
