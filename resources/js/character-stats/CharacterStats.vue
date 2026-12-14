<script setup>
import { ref, shallowRef } from 'vue';
import StatModifiers from './StatModifiers.vue';

const { page } = defineProps({ page: { type: Object, required: true } });
const state = shallowRef(page.state);
const hadFreePoints = ref(page.state.allocation.free > 0);
const status = ref('');

function applySnapshot(snapshot, message) {
    state.value = snapshot;
    hadFreePoints.value ||= snapshot.allocation.free > 0;
    for (const key of ['mana_barrier', 'accuracy', 'crit_resist']) {
        const row = document.getElementById('character-stat-' + key)?.parentElement;
        if (row) row.hidden = snapshot.values[key]?.text === '';
    }
    status.value = message;
    return true;
}

function openAllocation(event) {
    if (window.parent === window || typeof window.parent.openPtsModal !== 'function') return;

    event.preventDefault();
    status.value = '';
    window.parent.openPtsModal({ ...state.value.allocation, saveUrl: page.saveUrl });
}

function resourcePercent(resource) {
    return resource.max > 0 ? Math.min(100, Math.round(resource.current * 100 / resource.max)) : 0;
}

defineExpose({ applySnapshot });
</script>

<template>
    <Teleport to="#character-class-badge">
        <span class="char-class-badge" :style="{ '--class-accent': state.class.color }">{{ state.class.label }}</span>
    </Teleport>

    <Teleport v-for="(value, key) in state.values" :key="key" :to="`#character-stat-${key}`">
        {{ value.text }}<StatModifiers :modifiers="value.modifiers" />
    </Teleport>

    <Teleport v-for="key in ['hp', 'mp']" :key="key" :to="`#character-resource-${key}`">
        <div class="char-resource-label">
            {{ page.labels[key] }} <b :class="`char-resource-current--${key}`">{{ state[key].current }}</b>
            / <b class="char-resource-max">{{ state[key].max }}</b><StatModifiers :modifiers="state[key].details.modifiers" />
        </div>
        <div class="char-bar-wrap char-resource-bar">
            <div class="char-bar-fill" :class="`char-bar-${key}`" :style="{ width: `${resourcePercent(state[key])}%` }"></div>
        </div>
    </Teleport>

    <Teleport to="#character-allocation">
        <template v-if="hadFreePoints">
            <div class="char-freepoints">
                {{ page.labels.free }} <b>{{ state.allocation.free }}</b>
                <a v-if="state.allocation.free > 0" :href="page.pointsUrl" @click="openAllocation">{{ page.labels.allocate }}</a>
            </div>
            <div class="char-save-status" role="status">{{ status }}</div>
        </template>
    </Teleport>
</template>
