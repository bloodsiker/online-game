<script setup>
import { computed } from 'vue';

const props = defineProps({
    image: { type: String, required: true },
    name: { type: String, required: true },
    effect: { type: Object, required: true },
});

// Anchors match the wall torches and the lantern behind the gate.
const roadLights = [[29.8, 45.2, 1, true], [70.3, 44.6, 1, true], [54.7, 51.4, .55, false]];
const roadSparks = [[29.8, 45.2], [30, 45.5], [70.3, 44.6], [70, 44.8], [29.5, 45.2], [70.5, 44.5]];
const southernLights = [[8.1, 39.8, 1.24, true], [91.5, 36.9, 1.24, true]];
const southernSparks = [[8.1, 39], [91.5, 36], [8.4, 38.7], [91.8, 35.7], [7.9, 39.3], [91.3, 36.4]];
const isSouthernGate = computed(() => props.effect.preset === 'southern_gate');
const lights = computed(() => isSouthernGate.value ? southernLights : roadLights);
const lighting = computed(() => ({
    '--gate-speed': (props.effect.speed ?? 100) / 100,
    '--gate-intensity': (props.effect.intensity ?? 100) / 150,
}));
const visibleSparks = computed(() => {
    const sparks = isSouthernGate.value ? southernSparks : roadSparks;
    return sparks.slice(0, Math.ceil(sparks.length * (props.effect.density ?? 100) / 100));
});
</script>

<template>
    <div class="misty-gate" :style="lighting">
        <img :src="image" :alt="name">
        <div v-if="!isSouthernGate" class="gate-canopy" aria-hidden="true">
            <span class="gate-bough gate-bough--left"><img :src="image" alt=""></span>
            <span class="gate-bough gate-bough--right"><img :src="image" alt=""></span>
        </div>
        <div class="gate-effects" :class="{ 'gate-effects--southern': isSouthernGate }" aria-hidden="true">
            <span v-if="isSouthernGate" class="gate-passage-mist"></span>
            <template v-else>
                <span class="gate-mist gate-mist--left"></span>
                <span class="gate-mist gate-mist--right"></span>
            </template>
            <span v-for="([x, y, size, openFlame], index) in lights" :key="index" class="gate-torch"
                  :class="{ 'gate-torch--open': openFlame }"
                  :style="{ left: x + '%', top: y + '%', '--size': size, '--phase': `${-index * 1.47}s` }"></span>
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
    --bough-angle: 2.2deg;
    --bough-anchor: 6% 44%;
    --bough-delay: -1s;
}
.gate-bough--right {
    --canopy-x: 94%;
    --bough-angle: -1.9deg;
    --bough-anchor: 95% 46%;
    --bough-delay: -2.4s;
}
.gate-bough img {
    transform-origin: var(--bough-anchor);
    animation: gate-bough-sway calc(4.8s / var(--gate-speed)) var(--bough-delay) ease-in-out infinite;
}
.gate-effects {
    opacity: var(--gate-intensity);
}
.gate-effects--southern {
    --torch-min-opacity: .62;
    --flame-min-opacity: .74;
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
.gate-passage-mist {
    inset: 41% 30% 31% 45%;
    --mist-drift: -13%;
    background: radial-gradient(ellipse, #a5e8ca96, #85c4a63d 43%, transparent 72%);
    mix-blend-mode: screen;
    animation: gate-mist-drift calc(8s / var(--gate-speed)) -2s ease-in-out infinite alternate;
}
.gate-torch {
    --flame-cycle: calc(4.6s / var(--gate-speed));
    width: calc(17% * var(--size));
    height: calc(19% * var(--size));
    border-radius: 50%;
    background: radial-gradient(ellipse, #ffe2a8de, #ffb56169 27%, #e8843632 48%, transparent 71%);
    mix-blend-mode: screen;
    animation: gate-torch-glow var(--flame-cycle) var(--phase) ease-in-out infinite;
}
.gate-torch--open::after {
    content: '';
    position: absolute;
    bottom: 47%;
    left: 50%;
    width: 13%;
    height: 24%;
    border-radius: 68% 29% 52% 46% / 75% 69% 32% 29%;
    background:
        radial-gradient(ellipse at 48% 74%, #fff8d2 0%, #ffd37a 28%, transparent 64%),
        linear-gradient(0deg, #f9791abf, #ffb349c2 51%, #f882392e 100%);
    box-shadow: 0 0 3px #ffc16eaa, 0 -1px 7px #ff8a344d;
    transform-origin: center bottom;
    animation: gate-flame-swell var(--flame-cycle) var(--phase) ease-in-out infinite;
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
    69% { transform: rotate(calc(var(--bough-angle) * -.5)); }
}
@keyframes gate-mist-drift {
    from { transform: translateX(0) scale(.94); opacity: .37; }
    to { transform: translateX(var(--mist-drift)) scale(1.04); opacity: .78; }
}
@keyframes gate-torch-glow {
    0%, 100% { opacity: var(--torch-min-opacity, .45); transform: translate(-50%, -50%) scale(.86); }
    38% { opacity: .85; transform: translate(-50%, -50%) scale(1.13); }
    58% { opacity: .69; transform: translate(-50%, -50%) scale(1.02); }
    76% { opacity: .52; transform: translate(-50%, -50%) scale(.91); }
}
@keyframes gate-flame-swell {
    0%, 100% { opacity: var(--flame-min-opacity, .58); transform: translateX(-50%) rotate(-6deg) scale(.75, .67); }
    38% { opacity: 1; transform: translateX(-50%) rotate(9deg) scale(1.15, 1.29); }
    58% { opacity: .84; transform: translateX(-50%) rotate(-8deg) scale(.98, 1.02); }
    76% { opacity: .65; transform: translateX(-50%) rotate(4deg) scale(.84, .78); }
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
