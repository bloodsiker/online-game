<script setup>
import { computed, ref } from 'vue';
import SettingField from './SettingField.vue';
import { codeLabel, conflictingLabel, resetAll as resetAllHotkeys } from './hotkeys';

const props = defineProps({
    rows: { type: Array, required: true },
    magicRows: { type: Array, required: true },
    hotkeys: { type: Object, required: true },
    magicHotkeys: { type: Object, required: true },
    forbidden: { type: Array, default: () => [] },
    labels: { type: Object, required: true },
});
const emit = defineEmits(['update:hotkeys', 'update:magicHotkeys']);

const recording = ref(null);
const message = ref('');
const swallowSpace = ref(false);

function hotkeyValue(row) {
    return props.hotkeys[row.action] ?? row.value ?? row.default;
}

function magicValue(row) {
    return props.magicHotkeys[row.id] ?? row.value ?? '';
}

const allRows = computed(() => [
    ...props.rows.map(row => ({
        key: `hotkey:${row.action}`,
        label: row.label,
        code: hotkeyValue(row),
    })),
    ...props.magicRows.filter(row => magicValue(row)).map(row => ({
        key: `magic:${row.id}`,
        label: row.label,
        code: magicValue(row),
    })),
]);

function keyFor(kind, id) {
    return `${kind}:${id}`;
}

function start(kind, id, event) {
    recording.value = keyFor(kind, id);
    message.value = '';
    event.currentTarget.focus();
}

function assign(kind, id, code) {
    const target = keyFor(kind, id);
    const ownerLabel = conflictingLabel(allRows.value, code, target);
    if (ownerLabel) {
        message.value = props.labels.hotkeys_taken.replace(':action', ownerLabel);
        return false;
    }

    if (kind === 'hotkey') {
        emit('update:hotkeys', { ...props.hotkeys, [id]: code });
    } else {
        emit('update:magicHotkeys', { ...props.magicHotkeys, [id]: code });
    }
    message.value = '';

    return true;
}

function onKeydown(event, kind, id) {
    if (recording.value !== keyFor(kind, id)) return;
    event.preventDefault();
    event.stopPropagation();

    if (event.code === 'Escape') {
        recording.value = null;
        return;
    }
    if (event.ctrlKey || event.altKey || event.metaKey || !event.code || props.forbidden.includes(event.code)) {
        return;
    }
    if (event.code === 'Space') swallowSpace.value = true;
    if (assign(kind, id, event.code)) recording.value = null;
}

function onKeyup(event) {
    if (event.code === 'Space' && swallowSpace.value) {
        swallowSpace.value = false;
        event.preventDefault();
    }
}

function stop(kind, id) {
    if (recording.value === keyFor(kind, id)) recording.value = null;
}

function reset(row) {
    assign('hotkey', row.action, row.default);
}

function resetAll() {
    const next = resetAllHotkeys(props.rows, props.magicRows);
    emit('update:hotkeys', next.hotkeys);
    emit('update:magicHotkeys', next.magicHotkeys);
    message.value = '';
    recording.value = null;
}
</script>

<template>
    <section class="game-settings-section">
        <h2>{{ labels.hotkeys }}</h2>
        <p class="game-settings-note">{{ labels.hotkeys_note }}</p>
        <p class="game-settings-note" role="status" style="min-height:1.2em">{{ message }}</p>
        <div class="game-settings-grid">
            <SettingField v-for="row in rows" :key="row.action" class="hotkey-row" :label-for="`hotkey-${row.action}`"
                          :label="row.label" :hint="labels.hotkeys_hint">
                <button :id="`hotkey-${row.action}`" type="button" class="settings-sound-preview hotkey-button"
                        :aria-label="`${row.label}: ${labels.hotkeys_press_key}`"
                        @click="start('hotkey', row.action, $event)"
                        @keydown="onKeydown($event, 'hotkey', row.action)"
                        @keyup="onKeyup"
                        @blur="stop('hotkey', row.action)">{{ recording === `hotkey:${row.action}` ? labels.hotkeys_press_key : codeLabel(hotkeyValue(row)) }}</button>
                <button type="button" class="settings-sound-preview hotkey-reset" :title="labels.hotkeys_reset"
                        :aria-label="labels.hotkeys_reset" @click="reset(row)">&#8634;</button>
            </SettingField>
        </div>

        <h2 style="margin-top:10px">{{ labels.hotkeys_magic }}</h2>
        <p class="game-settings-note">{{ labels.hotkeys_magic_note }}</p>
        <p v-if="!magicRows.length" class="game-settings-note">{{ labels.hotkeys_magic_empty }}</p>
        <div v-else class="game-settings-grid">
            <SettingField v-for="row in magicRows" :key="row.id" class="hotkey-row" :label-for="`hotkey-magic-${row.id}`"
                          :label="row.label" :hint="labels.hotkeys_hint">
                <button :id="`hotkey-magic-${row.id}`" type="button" class="settings-sound-preview hotkey-button"
                        :aria-label="`${row.label}: ${labels.hotkeys_press_key}`"
                        @click="start('magic', row.id, $event)"
                        @keydown="onKeydown($event, 'magic', row.id)"
                        @keyup="onKeyup"
                        @blur="stop('magic', row.id)">{{ recording === `magic:${row.id}` ? labels.hotkeys_press_key : codeLabel(magicValue(row)) }}</button>
                <button type="button" class="settings-sound-preview hotkey-reset" :title="labels.hotkeys_reset"
                        :aria-label="labels.hotkeys_reset" @click="assign('magic', row.id, '')">&#8634;</button>
            </SettingField>
        </div>

        <p class="hotkeys-reset-all">
            <span class="butt1 pointer"><span><input type="button" :value="labels.hotkeys_reset_all" @click="resetAll"></span></span>
            <span class="hotkeys-reset-note">{{ labels.hotkeys_save_reminder }}</span>
        </p>
    </section>
</template>
