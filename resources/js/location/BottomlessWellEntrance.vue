<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    image: { type: String, required: true },
    effect: { type: Object, required: true },
});

// Default points follow the carving and lava in the original well illustration.
const runes = [[50, 11], [32, 15], [64, 15], [17, 23], [8.5, 40], [92, 42], [12.5, 70], [87.5, 70]];
const embers = [
    [3, 32], [9, 27], [11, 24], [15, 18], [17, 23], [24, 27], [29, 26], [33, 29], [3, 59], [8, 64],
    [16, 85], [24, 91], [30, 88], [38, 96], [44, 97], [55, 97], [64, 85], [72, 97], [83, 91], [91, 92], [97, 75],
];
const ash = [[16, 45], [82, 30], [28, 64], [72, 57], [48, 51], [92, 65], [57, 73], [35, 74]];
const motes = [[48, 79], [51, 81], [53, 82], [55, 80], [57, 81], [59, 78], [61, 77]];

const lightStyle = computed(() => ({
    '--well-intensity': (props.effect.intensity ?? 100) / 100,
    '--well-speed': (props.effect.speed ?? 100) / 100,
}));

function particleCount(points) {
    return points.slice(0, Math.ceil(points.length * (props.effect.density ?? 100) / 100));
}

function position([x, y], index) {
    return { '--x': `${x}%`, '--y': `${y}%`, '--phase': `${-index * 1.27}s` };
}
</script>

<template>
    <div class="well-entrance">
        <img :src="image" :alt="name">
        <div class="well-lighting" :style="lightStyle" aria-hidden="true">
            <span class="well-depth-glow"></span>
            <span class="well-mist"></span>
            <span class="well-mist well-mist--wide"></span>
            <span class="well-lava-glow"></span>
            <span class="well-lava-fall"></span>
            <span v-for="(point, index) in effect.points?.runes ?? runes" :key="index" class="well-rune-glow" :style="position(point, index)"></span>
            <span v-for="(point, index) in particleCount(effect.points?.embers ?? embers)" :key="'ember-' + index" class="well-particle well-ember" :style="position(point, index)"></span>
            <span v-for="(point, index) in particleCount(ash)" :key="'ash-' + index" class="well-particle well-ash" :style="position(point, index)"></span>
            <span v-for="(point, index) in particleCount(motes)" :key="'mote-' + index" class="well-particle well-mote" :style="position(point, index)"></span>
        </div>
    </div>
</template>

<style scoped>
.well-entrance {
    position: relative;
    isolation: isolate;
    overflow: hidden;
}
.well-entrance img {
    display: block;
    width: 100%;
    height: auto;
}
.well-lighting {
    display: none;
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.well-depth-glow, .well-mist, .well-lava-glow, .well-lava-fall, .well-rune-glow, .well-particle { position: absolute; }
.well-depth-glow {
    inset: 33% 18% 16% 25%;
    background: radial-gradient(ellipse at 49% 96%, #e1b7ff, #ae5af0b3 15%, #6932bb75 36%, #44167e30 58%, transparent 73%);
    mix-blend-mode: screen;
    transform-origin: 49% 96%;
    animation: well-breathe calc(5.4s / var(--well-speed)) ease-in-out infinite alternate;
}
.well-mist {
    --mist-drift: -12%;
    inset: 57% 23% 17% 32%;
    background:
        radial-gradient(ellipse at 59% 58%, #d78cff9e, transparent 48%),
        radial-gradient(ellipse at 30% 63%, #8452e188, transparent 51%),
        radial-gradient(ellipse at 70% 24%, #963ddd5e, transparent 45%);
    mix-blend-mode: screen;
    animation: well-mist-rise calc(7s / var(--well-speed)) -2s ease-out infinite;
}
.well-mist--wide {
    --mist-drift: 16%;
    inset: 52% 16% 19% 24%;
    animation-duration: calc(9s / var(--well-speed));
    animation-delay: -6s;
}
.well-lava-glow {
    inset: 0;
    background:
        radial-gradient(ellipse at 16% 10%, #ffb553a2, transparent 22%),
        radial-gradient(ellipse at 9% 28%, #ff762267, transparent 16%),
        radial-gradient(ellipse at 26% 90%, #ff9f597b, transparent 18%),
        radial-gradient(ellipse at 90% 94%, #ff852c96, transparent 19%);
    mix-blend-mode: screen;
    animation: well-lava calc(4.6s / var(--well-speed)) ease-in-out infinite alternate;
}
.well-lava-fall {
    top: 4%;
    left: 16%;
    width: 5%;
    height: 9%;
    overflow: hidden;
    mix-blend-mode: screen;
    mask-image: radial-gradient(ellipse, #000 20%, #000b 42%, transparent 72%);
}
.well-lava-fall::before {
    content: '';
    position: absolute;
    inset: -100% 0 0;
    background: repeating-linear-gradient(172deg, transparent 0 19%, #ff9a2420 25%, #ffce7478 35%, transparent 50%);
    animation: well-lava-flow calc(2.4s / var(--well-speed)) linear infinite;
}
.well-rune-glow {
    left: var(--x);
    top: var(--y);
    width: 10%;
    aspect-ratio: 1;
    transform: translate(-50%, -50%);
    border-radius: 50%;
    background: radial-gradient(ellipse, #f4dfffdf, #c580ffd4 17%, #9a41ff84 35%, transparent 69%);
    mix-blend-mode: screen;
    animation: well-runes calc(5.8s / var(--well-speed)) var(--phase) ease-in-out infinite;
}
.well-particle {
    left: var(--x);
    top: var(--y);
    border-radius: 50%;
    animation: well-drift calc(var(--duration) / var(--well-speed)) var(--phase) linear infinite;
    --drift: 24px;
}
.well-particle:nth-child(2n) { --drift: -22px; }
.well-ember {
    --duration: 5.2s;
    --rise: -112px;
    --brightness: 1;
    width: 3px;
    height: 3px;
    background: #ffe1a4;
    box-shadow: 0 0 6px 1px #ff7a40dc;
}
.well-ember:nth-child(3n) { --duration: 6.8s; }
.well-ash {
    --duration: 10s;
    --rise: -34px;
    --brightness: 0.68;
    width: 2px;
    height: 1px;
    background: #d3c0b6;
}
.well-mote {
    --duration: 6.4s;
    --rise: -90px;
    --brightness: 0.9;
    width: 2px;
    height: 2px;
    background: #eed2ff;
    box-shadow: 0 0 7px 1px #a355ff;
}
@media (prefers-reduced-motion: no-preference) {
    .well-lighting { display: block; }
}
@keyframes well-breathe {
    from { opacity: 0.27; transform: scaleY(0.8); }
    to { opacity: calc(0.92 * var(--well-intensity)); transform: scaleY(1.12); }
}
@keyframes well-mist-rise {
    from { opacity: 0; transform: translate(8%, 10%) scale(0.75); }
    35% { opacity: calc(0.62 * var(--well-intensity)); }
    to { opacity: 0; transform: translate(var(--mist-drift), -48%) scale(1.25); }
}
@keyframes well-lava {
    from { opacity: 0.18; }
    35% { opacity: 0.48; }
    55% { opacity: 0.32; }
    to { opacity: calc(0.68 * var(--well-intensity)); }
}
@keyframes well-lava-flow {
    to { transform: translateY(50%); }
}
@keyframes well-runes {
    0%, 100% { opacity: 0.15; }
    42% { opacity: calc(0.92 * var(--well-intensity)); }
    70% { opacity: 0.3; }
}
@keyframes well-drift {
    from { opacity: 0; transform: translate(0, 0); }
    28% { opacity: calc(var(--brightness) * var(--well-intensity)); }
    to { opacity: 0; transform: translate(var(--drift), var(--rise)); }
}
</style>
