<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    effect: { type: Object, required: true },
    percent: { type: Number, required: true },
    seconds: { type: Number, required: true },
});

const t = (key) => window.gameTranslate(key);
const FALLBACK_IMAGE = '/main/images/effects-unavailable.png';
const root = ref(null);
const tooltip = ref(null);
const ready = ref(false);
const imageHidden = ref(false);

function formatTime(s) {
    if (s >= 3600) return `${Math.floor(s / 3600)}${t('ч')} ${Math.floor((s % 3600) / 60)}${t('м')}`;
    if (s >= 60) return `${Math.floor(s / 60)}${t('м')} ${s % 60}${t('с')}`;
    return `${s}${t('с')}`;
}

function onImageLoad() {
    ready.value = true;
}

function onImageError() {
    imageHidden.value = true;
    ready.value = true;
}

// Подсказка не выходит за блок эффектов по ширине (сужается и растёт по высоте), по высоте — в окно.
function positionTooltip() {
    const element = root.value;
    const tip = tooltip.value;
    if (!element || !tip) return;
    const padding = 6;
    const gap = 7;
    const block = element.closest('.effects-container');
    const blockRect = block?.getBoundingClientRect();
    const blockLeft = Math.max(padding, blockRect ? blockRect.left : padding);
    const blockRight = Math.min(window.innerWidth - padding, blockRect ? blockRect.right : window.innerWidth - padding);

    tip.style.maxWidth = `${Math.max(120, blockRight - blockLeft - padding * 2)}px`;
    const icon = element.getBoundingClientRect();
    const width = tip.offsetWidth;
    const height = tip.offsetHeight;
    const left = Math.min(Math.max(blockLeft, icon.left + (icon.width - width) / 2), Math.max(blockLeft, blockRight - width));
    const top = icon.top - height - gap >= padding ? icon.top - height - gap : icon.bottom + gap;
    tip.style.left = `${left}px`;
    tip.style.top = `${Math.min(Math.max(padding, top), Math.max(padding, window.innerHeight - height - padding))}px`;
}

// Новое изображение — ждём загрузки; описание могло поменять размер подсказки.
watch(() => props.effect.image, () => {
    ready.value = false;
    imageHidden.value = false;
});
watch(() => [props.effect.name, props.effect.description], () => nextTick(() => {
    if (root.value?.matches(':hover')) positionTooltip();
}));
</script>

<template>
    <div ref="root" class="effect-item" :class="{ 'effect-item-ready': ready, removing: effect.removing }" :data-effect-id="effect.id"
         tabindex="0" :title="effect.name" @mouseenter="positionTooltip" @focusin="positionTooltip">
        <svg class="effect-timeline" viewBox="0 0 40 40" aria-hidden="true">
            <rect class="effect-timeline-track" x="2" y="2" width="36" height="36" rx="5" pathLength="100"></rect>
            <rect class="effect-timeline-progress" x="2" y="2" width="36" height="36" rx="5" pathLength="100" :data-timeline-id="effect.id"
                  :style="{ strokeDasharray: '100 100', strokeDashoffset: String(percent - 100) }"></rect>
        </svg>
        <span class="effect-icon"><img :src="effect.image || FALLBACK_IMAGE" :alt="effect.name" :style="imageHidden ? { display: 'none' } : null"
                                       @load="onImageLoad" @error="onImageError"></span>
        <span ref="tooltip" class="effect-tooltip">
            <span class="effect-tooltip-name">{{ effect.name }}</span>
            <span class="effect-tooltip-description" v-html="effect.description || t('Активный эффект.')"></span>
            <span class="effect-tooltip-duration" :data-tooltip-duration-id="effect.id">{{ t('Осталось:') }} {{ formatTime(seconds) }}</span>
        </span>
    </div>
</template>
