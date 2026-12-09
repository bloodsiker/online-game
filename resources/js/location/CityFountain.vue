<script setup>
import { computed } from 'vue';

const props = defineProps({
    image: { type: String, required: true },
    name: { type: String, required: true },
    effect: { type: Object, required: true },
});

// Percentages match the tiers and the pool in the City Heart illustration.
const streams = [
    [50, 36, -9, 8], [50, 36, 8, 8],
    [47.5, 43, -18, 8], [52.5, 43, 15, 8],
    [46, 47, -13, 6], [54, 47, 12, 6],
];
const spray = [[42, 51], [45, 53], [48, 54], [51, 54], [54, 53], [58, 51], [49, 43], [52, 45]];
const density = computed(() => Math.ceil(spray.length * (props.effect.density ?? 100) / 100));
const lighting = computed(() => ({
    '--fountain-speed': (props.effect.speed ?? 100) / 100,
    '--fountain-intensity': (props.effect.intensity ?? 100) / 100,
}));
</script>

<template>
    <div class="city-fountain">
        <img :src="image" :alt="name">
        <div class="fountain-water" :style="lighting" aria-hidden="true">
            <span class="fountain-mist"></span>
            <span v-for="ring in 3" :key="ring" class="fountain-ripple" :style="{ '--delay': `${-ring * .9}s` }"></span>
            <span v-for="([x, y, angle, length], index) in streams" :key="'stream-' + index" class="fountain-stream"
                  :style="{ left: x + '%', top: y + '%', height: length + '%', '--angle': angle + 'deg', '--delay': `${-index * .21}s` }"></span>
            <span v-for="([x, y], index) in spray.slice(0, density)" :key="'drop-' + index" class="fountain-drop"
                  :style="{ left: x + '%', top: y + '%', '--drift': index % 2 ? '350%' : '-350%', '--delay': `${-index * .28}s` }"></span>
            <span class="fountain-wet-stones"></span>
            <span class="fountain-overflow"></span>
            <span class="fountain-overflow fountain-overflow--side"></span>
            <span class="fountain-ground-ripple"></span>
        </div>
    </div>
</template>

<style scoped>
.city-fountain {
    position: relative;
    isolation: isolate;
}
.city-fountain img {
    display: block;
    width: 100%;
    height: auto;
}
.fountain-water {
    display: none;
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    opacity: calc(var(--fountain-intensity) * .66);
}
.fountain-water > span {
    position: absolute;
    mix-blend-mode: screen;
}
.fountain-mist {
    inset: 46% 37% 44% 37%;
    background: radial-gradient(ellipse, #c6f7f9a8, #c6f7f92b 43%, transparent 72%);
    animation: fountain-mist calc(3.8s / var(--fountain-speed)) ease-in-out infinite alternate;
}
.fountain-ripple {
    inset: 46% 38% 44% 38%;
    border: 1px solid #c4f8ffb5;
    border-radius: 50%;
    box-shadow: 0 0 3px #a0e5ed90;
    animation: fountain-ripple calc(2.7s / var(--fountain-speed)) var(--delay) ease-out infinite;
}
.fountain-stream {
    width: max(1px, .45%);
    border-radius: 50%;
    background: linear-gradient(transparent, #d8fcff 30%, #a3e5ec75 75%, transparent);
    transform-origin: top center;
    animation: fountain-stream calc(1.05s / var(--fountain-speed)) var(--delay) linear infinite;
}
.fountain-drop {
    width: max(1px, .55%);
    aspect-ratio: 1;
    border-radius: 50%;
    background: #e0fdff;
    animation: fountain-drop calc(1.7s / var(--fountain-speed)) var(--delay) ease-out infinite;
}
.fountain-water > .fountain-wet-stones {
    inset: 62% 45% 33% 46%;
    background: radial-gradient(ellipse, #2c332487, #43433047 45%, transparent 73%);
    transform: rotate(-12deg);
    mix-blend-mode: multiply;
}
.fountain-overflow {
    top: 55.5%;
    left: 49.3%;
    width: 1.15%;
    height: 8.4%;
    border-radius: 35% 30% 50% 50%;
    background: linear-gradient(90deg, transparent, #bceff374 42%, #e9fffac9 55%, transparent 88%);
    transform: rotate(-3deg);
    transform-origin: top center;
}
.fountain-overflow--side {
    top: 56%;
    left: 51.2%;
    width: .65%;
    height: 7.5%;
    opacity: .55;
    transform: rotate(4deg);
}
.fountain-overflow::after {
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background: linear-gradient(transparent, #f1fffb 48%, transparent);
    content: '';
    animation: fountain-overflow-glint calc(1.4s / var(--fountain-speed)) ease-in infinite;
}
.fountain-overflow--side::after {
    animation-delay: -.7s;
}
.fountain-ground-ripple {
    inset: 63% 46% 34.5% 47%;
    border: 1px solid #d4f8ef9c;
    border-radius: 50%;
    animation: fountain-ripple calc(2.1s / var(--fountain-speed)) -.6s ease-out infinite;
}
@keyframes fountain-mist {
    from { opacity: .2; transform: translateY(7%) scale(.86); }
    to { opacity: .72; transform: translateY(-9%) scale(1.07); }
}
@keyframes fountain-ripple {
    from { opacity: .7; transform: scale(.28); }
    to { opacity: 0; transform: scale(.97); }
}
@keyframes fountain-stream {
    0% { opacity: 0; transform: rotate(var(--angle)) scaleY(.35); }
    35% { opacity: .85; }
    100% { opacity: 0; transform: rotate(var(--angle)) translateY(22%) scaleY(.9); }
}
@keyframes fountain-drop {
    0%, 100% { opacity: 0; }
    25% { opacity: .95; }
    70% { transform: translate(var(--drift), -560%); opacity: .24; }
    100% { transform: translate(var(--drift), -700%); }
}
@keyframes fountain-overflow-glint {
    0% { opacity: 0; transform: translateY(-30%) scaleY(.38); }
    35% { opacity: .85; }
    100% { opacity: 0; transform: translateY(43%) scaleY(.62); }
}
@media (prefers-reduced-motion: no-preference) {
    .fountain-water { display: block; }
}
</style>
