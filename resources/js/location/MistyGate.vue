<script setup>
import { computed } from 'vue';

const props = defineProps({
    image: { type: String, required: true },
    name: { type: String, required: true },
    effect: { type: Object, required: true },
});

// Anchors match the wall torches and the lantern behind the gate.
const lights = [[29.8, 45.2, 1], [70.3, 44.6, 1], [54.7, 51.4, .55]];
const sparks = [[29.8, 45.2], [30, 45.5], [70.3, 44.6], [70, 44.8], [29.5, 45.2], [70.5, 44.5]];
const lighting = computed(() => ({
    '--gate-speed': (props.effect.speed ?? 100) / 100,
    '--gate-intensity': (props.effect.intensity ?? 100) / 150,
}));
const visibleSparks = computed(() => sparks.slice(0, Math.ceil(sparks.length * (props.effect.density ?? 100) / 100)));
</script>

<template>
    <div class="misty-gate" :style="lighting">
        <img :src="image" :alt="name">
        <div class="gate-canopy" aria-hidden="true">
            <span class="gate-bough gate-bough--left"><img :src="image" alt=""></span>
            <span class="gate-bough gate-bough--right"><img :src="image" alt=""></span>
        </div>
        <div class="gate-effects" aria-hidden="true">
            <span class="gate-mist gate-mist--left"></span>
            <span class="gate-mist gate-mist--right"></span>
            <span v-for="([x, y, size], index) in lights" :key="index" class="gate-torch"
                  :style="{ left: x + '%', top: y + '%', '--size': size, '--phase': `${-index * .94}s` }"></span>
            <span v-for="([x, y], index) in visibleSparks" :key="'spark-' + index" class="gate-spark"
                  :style="{ left: x + '%', top: y + '%', '--drift': index % 2 ? '480%' : '-480%', '--phase': `${-index * .68}s` }"></span>
        </div>
    </div>
</template>

<style scoped>
.misty-gate { position: relative; isolation: isolate; }
.misty-gate img { display: block; width: 100%; height: auto; }
.gate-canopy, .gate-effects {
    display: none;
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
}
.gate-bough {
    position: absolute;
    inset: 0;
    mask-image: radial-gradient(ellipse 43% 32% at var(--canopy-x) 1%, #000 40%, transparent 97%);
}
.gate-bough--left {
    --canopy-x: 7%;
    --bough-angle: .95deg;
    --bough-anchor: 6% 44%;
    --bough-delay: -1.4s;
}
.gate-bough--right {
    --canopy-x: 94%;
    --bough-angle: -.85deg;
    --bough-anchor: 95% 46%;
    --bough-delay: -4.2s;
}
.gate-bough img {
    transform-origin: var(--bough-anchor);
    animation: gate-bough-sway calc(8s / var(--gate-speed)) var(--bough-delay) ease-in-out infinite;
}
.gate-effects {
    opacity: var(--gate-intensity);
}
.gate-effects > span { position: absolute; }
.gate-mist {
    top: 56%;
    width: 43%;
    height: 15%;
    background: radial-gradient(ellipse, #c4dce790, #9cbbca45 45%, transparent 72%);
    mix-blend-mode: screen;
    animation: gate-mist-drift calc(10s / var(--gate-speed)) ease-in-out infinite alternate;
}
.gate-mist--left { left: -11%; --mist-drift: 24%; }
.gate-mist--right { right: -10%; --mist-drift: -24%; animation-delay: -6s; }
.gate-torch {
    width: calc(17% * var(--size));
    height: calc(19% * var(--size));
    border-radius: 50%;
    background: radial-gradient(ellipse, #ffe2a8de, #ffb56169 27%, #e8843632 48%, transparent 71%);
    mix-blend-mode: screen;
    animation: gate-torch-flicker calc(2.8s / var(--gate-speed)) var(--phase) ease-in-out infinite;
}
.gate-spark {
    width: max(1px, .45%);
    aspect-ratio: 1;
    border-radius: 50%;
    background: #ffdd91;
    box-shadow: 0 0 3px #ff995a;
    animation: gate-spark-rise calc(2.9s / var(--gate-speed)) var(--phase) ease-out infinite;
}
@keyframes gate-bough-sway {
    0%, 100% { transform: rotate(0); }
    38% { transform: rotate(var(--bough-angle)); }
    69% { transform: rotate(calc(var(--bough-angle) * -.38)); }
}
@keyframes gate-mist-drift {
    from { transform: translateX(0) scale(.94); opacity: .37; }
    to { transform: translateX(var(--mist-drift)) scale(1.04); opacity: .78; }
}
@keyframes gate-torch-flicker {
    0%, 100% { opacity: .5; transform: translate(-50%, -50%) scale(.91); }
    28% { opacity: .82; transform: translate(-50%, -50%) scale(1.02); }
    57% { opacity: .55; transform: translate(-50%, -50%) scale(.92); }
    76% { opacity: .75; transform: translate(-50%, -50%) scale(1); }
}
@keyframes gate-spark-rise {
    0%, 100% { opacity: 0; }
    14% { opacity: .8; }
    70% { transform: translate(var(--drift), -1900%); opacity: 0; }
    100% { transform: translate(var(--drift), -2100%); }
}
@media (prefers-reduced-motion: no-preference) {
    .gate-canopy, .gate-effects { display: block; }
}
</style>
