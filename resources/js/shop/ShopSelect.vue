<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    name: { type: String, required: true },
    label: { type: String, default: '' },
    options: { type: Array, required: true },
});
const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const highlighted = ref(0);
const root = ref(null);
const selectedIndex = computed(() => Math.max(0, props.options.findIndex(o => String(o.value) === String(props.modelValue))));
const text = computed(() => props.options[selectedIndex.value]?.label ?? '--');

function show() {
    highlighted.value = selectedIndex.value;
    open.value = true;
}
function close() { open.value = false; }
function choose(index) {
    emit('update:modelValue', props.options[index].value);
    close();
}
function move(index) {
    highlighted.value = Math.max(0, Math.min(index, props.options.length - 1));
}
function keydown(event) {
    if (event.key === 'Escape' || event.key === 'Tab') {
        close();
        if (event.key === 'Escape') event.preventDefault();
    } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        if (!open.value) show();
        move(event.key === 'Home' ? 0 : event.key === 'End' ? props.options.length - 1
            : highlighted.value + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (open.value) choose(highlighted.value); else show();
    }
}
function focusout(event) {
    if (!root.value?.contains(event.relatedTarget)) close();
}
</script>

<template>
    <span ref="root" class="profile-select-wrap" :class="{ 'is-open': open }" @focusout="focusout">
        <input type="hidden" :name="name" :value="modelValue">
        <button type="button" class="profile-select profile-select-trigger" role="combobox" aria-haspopup="listbox"
                :aria-expanded="open" :aria-label="label || undefined" @click="open ? close() : show()" @keydown="keydown">{{ text }}</button>
        <div v-show="open" class="profile-select-list" role="listbox">
            <div v-for="(option, index) in options" :key="option.value" class="profile-select-option" role="option"
                 :class="{ 'is-highlighted': index === highlighted }" :aria-selected="index === selectedIndex"
                 @mousemove="highlighted = index" @mousedown.prevent @click="choose(index)">{{ option.label }}</div>
        </div>
    </span>
</template>
