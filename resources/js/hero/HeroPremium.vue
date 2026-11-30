<script setup>
import { onBeforeUnmount, ref } from 'vue';

// Бейдж премиума с обратным отсчётом; по истечении скрывается.
const props = defineProps({ premium: { type: Object, required: true } });
const t = (key) => window.gameTranslate(key);
const endsAt = performance.now() + props.premium.remaining * 1000;
const label = ref('');
const expired = ref(false);
const pad = (n) => String(n).padStart(2, '0');
let timer = null;

function tick() {
    const left = Math.max(0, Math.ceil((endsAt - performance.now()) / 1000));
    if (left <= 0) {
        expired.value = true;
        return;
    }
    const days = Math.floor(left / 86400);
    const clock = `${pad(Math.floor(left % 86400 / 3600))}:${pad(Math.floor(left % 3600 / 60))}:${pad(left % 60)}`;
    label.value = days > 0 ? `${days}${t('д')} ${clock}` : clock;
    timer = setTimeout(tick, 1000);
}

function open(event) {
    try {
        window.top.toLocation(props.premium.url);
    } catch {
        window.open(event.currentTarget.href, 'location');
    }
}

tick();
onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <a v-show="!expired" id="heroPremium" class="hero-premium" :href="premium.url" :style="{ '--premium-level': premium.level }"
       :title="premium.title" @click.prevent="open">
        <span class="hero-premium__crown" aria-hidden="true"></span>
        <span id="heroPremiumTime" class="hero-premium__time">{{ label }}</span>
    </a>
</template>
