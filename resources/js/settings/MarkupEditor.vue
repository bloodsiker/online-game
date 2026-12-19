<script setup>
import { nextTick, ref, shallowRef } from 'vue';

// Мини-редактор ББ-кодов анкеты. Разметку рендерит сервер (ProfileMarkupRenderer),
// предпросмотр берётся оттуда же — игрок видит ровно то, что увидят другие.
const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, required: true },
    name: { type: String, required: true },
    maxlength: { type: Number, default: 5000 },
    labels: { type: Object, required: true },
    markup: { type: Object, required: true },
    describedby: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue']);

const textarea = ref(null);
const dialog = ref(null);
const colorsOpen = ref(false);
const previewing = ref(false);
const previewHtml = ref('');
const loading = ref(false);
const items = shallowRef(null);
const t = key => props.labels[key] || key;

function setValue(value, selectionStart, selectionEnd) {
    emit('update:modelValue', value.slice(0, props.maxlength));
    nextTick(() => {
        textarea.value?.focus();
        textarea.value?.setSelectionRange(selectionStart, selectionEnd);
    });
}

function wrap(open, close) {
    const el = textarea.value;
    const value = props.modelValue;
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const selected = value.slice(start, end);
    setValue(value.slice(0, start) + open + selected + close + value.slice(end), start + open.length, start + open.length + selected.length);
}

function color(key) {
    colorsOpen.value = false;
    wrap(`[color=${key}]`, '[/color]');
}

function list() {
    const el = textarea.value;
    const value = props.modelValue;
    const lineStart = value.lastIndexOf('\n', el.selectionStart - 1) + 1;
    let lineEnd = value.indexOf('\n', el.selectionEnd);
    if (lineEnd === -1) lineEnd = value.length;
    const lines = value.slice(lineStart, lineEnd).split('\n')
        .map(line => (/^\s*\[\*\]/.test(line) ? line : `[*] ${line}`)).join('\n');
    setValue(value.slice(0, lineStart) + lines + value.slice(lineEnd), lineStart, lineStart + lines.length);
}

function insert(text) {
    const el = textarea.value;
    const value = props.modelValue;
    const start = el?.selectionStart ?? value.length;
    const end = el?.selectionEnd ?? value.length;
    setValue(value.slice(0, start) + text + value.slice(end), start + text.length, start + text.length);
}

async function openItems() {
    dialog.value.showModal();
    if (items.value !== null || loading.value) return;
    loading.value = true;
    try {
        const response = await fetch(props.markup.itemsUrl, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin', cache: 'no-store',
        });
        items.value = response.ok ? (await response.json()).items ?? [] : [];
    } catch {
        items.value = [];
    } finally {
        loading.value = false;
    }
}

function pickItem(item) {
    dialog.value.close();
    insert(`[[item_${item.id}]] `);
}

async function togglePreview() {
    if (previewing.value) {
        previewing.value = false;
        return;
    }
    loading.value = true;
    try {
        const response = await window.GameActionRequest.request(props.markup.previewUrl, {
            method: 'POST',
            body: new URLSearchParams({ text: props.modelValue }),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        // html приходит с сервера уже экранированным — пользовательский HTML туда не попадает.
        previewHtml.value = response.ok ? (await response.json()).html ?? '' : '';
        previewing.value = true;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="markup-editor">
        <div class="markup-toolbar" role="toolbar" :aria-controls="id">
            <button type="button" class="markup-btn" :title="t('markup_bold')" :aria-label="t('markup_bold')" :disabled="previewing" @click="wrap('[b]', '[/b]')"><b>Ж</b></button>
            <button type="button" class="markup-btn" :title="t('markup_italic')" :aria-label="t('markup_italic')" :disabled="previewing" @click="wrap('[i]', '[/i]')"><i>К</i></button>
            <button type="button" class="markup-btn" :title="t('markup_underline')" :aria-label="t('markup_underline')" :disabled="previewing" @click="wrap('[u]', '[/u]')"><u>Ч</u></button>
            <button type="button" class="markup-btn" :title="t('markup_strike')" :aria-label="t('markup_strike')" :disabled="previewing" @click="wrap('[s]', '[/s]')"><s>З</s></button>
            <span class="markup-colors">
                <button type="button" class="markup-btn" :title="t('markup_color')" :aria-label="t('markup_color')" :aria-expanded="colorsOpen" :disabled="previewing" @click="colorsOpen = !colorsOpen">
                    <span class="markup-color-icon">А</span>
                </button>
                <span v-if="colorsOpen" class="markup-palette">
                    <button v-for="(value, key) in markup.colors" :key="key" type="button" class="markup-swatch" :style="{ background: value }"
                            :title="key" :aria-label="key" @click="color(key)"></button>
                </span>
            </span>
            <button type="button" class="markup-btn" :title="t('markup_list')" :aria-label="t('markup_list')" :disabled="previewing" @click="list">•≡</button>
            <button type="button" class="markup-btn markup-btn--wide" :title="t('markup_item')" :aria-label="t('markup_item')" :disabled="previewing" @click="openItems">[⚔]</button>
            <button type="button" class="markup-btn markup-btn--wide markup-btn--right" :aria-pressed="previewing" :disabled="loading" @click="togglePreview">
                {{ previewing ? t('markup_edit') : t('markup_preview') }}
            </button>
        </div>

        <!-- eslint-disable-next-line vue/no-v-html -->
        <div v-if="previewing" class="markup-preview profile-markup" v-html="previewHtml"></div>
        <textarea v-show="!previewing" :id="id" ref="textarea" :value="modelValue" :name="name" class="profile-textarea" rows="10" :maxlength="maxlength"
                  :aria-describedby="describedby" @input="emit('update:modelValue', $event.target.value)"></textarea>

        <dialog ref="dialog" class="markup-items-dialog" :aria-label="t('markup_choose_item')" @click.self="dialog.close()">
            <div class="markup-items-head">
                <b>{{ t('markup_choose_item') }}</b>
                <button type="button" class="markup-btn" aria-label="×" @click="dialog.close()">×</button>
            </div>
            <div v-if="loading && items === null" class="markup-items-empty">{{ t('markup_loading') }}</div>
            <div v-else-if="!items?.length" class="markup-items-empty">{{ t('markup_no_items') }}</div>
            <ul v-else class="markup-items">
                <li v-for="item in items" :key="item.id">
                    <button type="button" class="markup-item" @click="pickItem(item)">
                        <img :src="item.image" alt="" width="30" height="30">
                        <span :style="{ color: item.color }">{{ item.name }}</span>
                        <span v-if="item.count > 1" class="markup-item-count">×{{ item.count }}</span>
                    </button>
                </li>
            </ul>
        </dialog>
    </div>
</template>
