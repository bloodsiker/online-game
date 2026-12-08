<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    href: { type: String, default: null },
    position: { type: String, default: 'right' },
    size: { type: Number, default: 100 },
    embedded: Boolean,
    preview: Boolean,
});
const fir = ref(null);
const highlighted = ref(false);
const hoverListeners = new AbortController();
let silhouette = null;

function isFirPoint(event) {
    const image = fir.value;
    if (!image?.naturalWidth) return false;

    const rect = image.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX >= rect.right || event.clientY < rect.top || event.clientY >= rect.bottom) {
        return false;
    }

    if (!silhouette) {
        const canvas = document.createElement('canvas');
        canvas.width = 96;
        canvas.height = Math.round(canvas.width * image.naturalHeight / image.naturalWidth);
        const context = canvas.getContext('2d');
        if (!context) return false;
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        silhouette = context.getImageData(0, 0, canvas.width, canvas.height);
    }

    const x = Math.floor((event.clientX - rect.left) / rect.width * silhouette.width);
    const y = Math.floor((event.clientY - rect.top) / rect.height * silhouette.height);
    return silhouette.data[(y * silhouette.width + x) * 4 + 3] > 96;
}

function overControl(event) {
    return event.target.closest?.('a, button, input, select, textarea, label, [role="button"], [role="link"], [contenteditable="true"]');
}

function trackFir(event) {
    highlighted.value = event.pointerType !== 'touch' && !overControl(event) && isFirPoint(event);
    document.body.classList.toggle('holiday-fir-target', highlighted.value && Boolean(props.href));
}

function openGiftPoint(event) {
    if (!props.href || event.defaultPrevented || event.button !== 0 || event.detail === 0
        || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || overControl(event) || !isFirPoint(event)) return;

    window.location.assign(props.href);
}

function clearHighlight() {
    highlighted.value = false;
    document.body.classList.remove('holiday-fir-target');
}

watch(() => props.href, clearHighlight);
onMounted(() => {
    if (props.preview) return;
    const options = { signal: hoverListeners.signal, passive: true };
    window.addEventListener('pointermove', trackFir, { ...options, capture: true });
    window.addEventListener('click', openGiftPoint, options);
    document.documentElement.addEventListener('pointerleave', clearHighlight, options);
    window.addEventListener('blur', clearHighlight, options);
});
onUnmounted(() => {
    hoverListeners.abort();
    if (!props.preview) clearHighlight();
});

// Positions follow the bulbs and ornaments in the original sprite.
const bulbs = [
    [52, 16.3], [48.2, 18.6],
    [42.9, 24.4], [46.8, 25.2], [49.3, 27.1], [54.4, 28.6], [57.7, 29.3],
    [64.0, 32.4], [60.2, 34.4], [53.0, 34.0], [51.0, 36.3], [47.0, 37.9], [42.6, 38.3], [37.5, 35.4],
    [55.6, 44.8], [58.4, 45.5], [63.6, 46.1], [67.4, 45.3], [66.6, 47.4], [64.1, 48.6],
    [26.0, 49.1], [28.8, 50.4], [32.2, 51.7], [39.0, 51.8], [45.0, 52.5], [51.2, 53.0],
    [68.0, 54.8], [73.0, 56.6], [75.3, 55.0], [69.8, 58.0], [66.4, 60.9], [61.2, 60.8],
    [56.2, 61.0], [50.5, 62.3], [47.0, 65.0], [41.2, 66.5], [35.8, 66.5], [32.0, 67.1],
    [18.1, 61.6], [23.1, 63.1], [28.3, 66.0], [14.4, 74.4], [18.8, 75.6], [22.8, 75.9],
    [27.3, 77.8], [30.8, 79.0], [36.1, 80.6], [41.0, 79.5],
    [46.8, 74.0], [49.9, 76.1], [54.6, 77.6], [58.5, 77.7], [63.2, 77.6],
    [69.0, 76.4], [73.4, 73.5], [75.9, 71.6], [84.0, 72.2],
];
const ornaments = [
    [43.2, 19.0], [51.4, 22.4], [41.5, 30.4], [57.5, 39.0],
    [47.8, 46.6], [70.3, 47.9], [59.2, 53.6], [35.2, 58.5], [76.4, 61.8],
    [23.7, 69.6], [55.6, 69.7], [13.0, 77.1], [84.0, 77.0], [27.5, 87.5],
];
const ornamentGlints = ornaments.map(point => {
    const duration = 6 + Math.random() * 9;
    return { ...position(point, -Math.random() * duration), '--duration': `${duration}s` };
});
const starColors = ['#ffc15a', '#ff5668', '#63cfff', '#71efae'];
const snowflakeCount = 48;
const snowflakes = Array.from({ length: snowflakeCount }, (_, index) => {
    const duration = 9 + Math.random() * 10;
    return {
        '--x': `${(index + Math.random()) / snowflakeCount * 100}%`,
        '--size': `${2.5 + Math.random() * 3.5}px`,
        '--drift': `${-20 + Math.random() * 40}px`,
        '--duration': `${duration}s`,
        '--phase': `${-Math.random() * duration}s`,
    };
});

function position([x, y], delay) {
    return { '--x': `${x}%`, '--y': `${y}%`, '--phase': `${delay}s` };
}
</script>

<template>
    <div class="backdrop" :class="{ 'backdrop--embedded': embedded }" aria-hidden="true">
        <div class="tree-scene" :class="'tree-scene--' + position" :style="{ '--tree-scale': size / 100 }">
            <div class="snowbank-base"></div>
            <div class="tree" :class="{ 'tree--highlighted': highlighted }">
                <img ref="fir" src="/img/location/holiday-fir.webp" width="600" height="900" alt="" draggable="false">
                <span v-for="(color, index) in starColors" :key="color" class="star-glow"
                      :style="{ '--color': color, '--phase': `${index * 3 - 12}s` }"></span>
                <span v-for="(point, index) in bulbs" :key="index" class="bulb"
                      :style="position(point, -(100 - point[1]) * 0.046)"></span>
                <span v-for="(style, index) in ornamentGlints" :key="index" class="glint" :style="style"></span>
            </div>
            <div class="snowbank-front"></div>
            <div class="snow">
                <span v-for="(style, index) in snowflakes" :key="index" class="snowflake" :style="style"></span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.backdrop {
    position: fixed;
    inset: 0;
    z-index: -1;
    overflow: hidden;
    pointer-events: none;
}
.backdrop--embedded {
    position: absolute;
    z-index: 0;
    container-type: size;
}
.tree-scene {
    position: absolute;
    inset-block-end: 0;
    inset-inline-end: clamp(8px, 7vw, 110px);
    width: min(92vw, calc(62dvh * var(--tree-scale)), 640px);
}
.tree-scene--left { inset-inline: clamp(8px, 7vw, 110px) auto; }
.tree-scene--center { inset-inline: 0; margin-inline: auto; }
.backdrop--embedded .tree-scene { width: min(92cqw, calc(62cqh * var(--tree-scale))); }
.backdrop--embedded .tree-scene--right { inset-inline: auto 4%; }
.backdrop--embedded .tree-scene--left { inset-inline: 4% auto; }
.tree {
    position: relative;
    opacity: 0.9;
    transform-origin: 50% 98%;
}
.tree img { display: block; width: 100%; height: auto; }
.snowbank-base, .snowbank-front {
    position: absolute;
    pointer-events: none;
}
.snowbank-base {
    inset: auto -4% 0;
    height: 13%;
    background: radial-gradient(ellipse at 50% 78%, #465d7852, #465d781a 54%, transparent 73%);
}
.snowbank-base::before, .snowbank-base::after, .snowbank-front {
    background:
        radial-gradient(ellipse at 34% 15%, #fff 8%, #f7fbffed 31%, transparent 70%),
        linear-gradient(165deg, #ebf5fb 16%, #d2e4f2 61%, #96b4cb);
    box-shadow: inset 0 -0.45em 0.7em #7899b44d, 0 0.25em 0.6em #526b8540;
}
.snowbank-base::before, .snowbank-base::after {
    content: '';
    position: absolute;
}
.snowbank-base::before {
    inset: 20% 49% 8% 7%;
    border-radius: 56% 44% 20% 37% / 84% 76% 24% 16%;
}
.snowbank-base::after {
    inset: 31% 4% 6% 53%;
    border-radius: 43% 57% 36% 24% / 73% 86% 14% 27%;
}
.snowbank-front {
    inset: auto 18% -1% 16%;
    height: 5%;
    border-radius: 61% 39% 25% 38% / 85% 76% 24% 15%;
}
.snow {
    display: none;
    position: absolute;
    inset: -5% -6% auto;
    height: 102%;
    overflow: hidden;
}
.snowflake {
    position: absolute;
    top: 0;
    left: var(--x);
    height: 100%;
}
.snowflake::before {
    content: '';
    display: block;
    width: var(--size);
    aspect-ratio: 1;
    border-radius: 50%;
    background: #fbfdff;
    box-shadow: 0 0 3px #53616f80;
}
.star-glow {
    position: absolute;
    left: 50%;
    top: 6.7%;
    width: 26%;
    aspect-ratio: 1;
    transform: translate(-50%, -50%);
    background: radial-gradient(circle, #fff9e5 2%, var(--color) 15%, transparent 70%);
    mix-blend-mode: screen;
    opacity: 0;
}
.star-glow:first-of-type { opacity: 0.35; }
.bulb, .glint {
    position: absolute;
    left: var(--x);
    top: var(--y);
    border-radius: 50%;
    transform: translate(-50%, -50%);
}
.bulb {
    width: 10%;
    aspect-ratio: 1;
    background: radial-gradient(circle, #fff8d9 6%, #ffe5a8 15%, #ffb742a6 32%, #ff9a2438 49%, transparent 70%);
    opacity: 0.24;
}
.bulb:nth-of-type(3n) {
    background: radial-gradient(circle, #fffde9 6%, #fff5c7 17%, #ffd8809e 31%, #ffd06c38 49%, transparent 70%);
}
.glint {
    width: 7.5%;
    aspect-ratio: 1;
    background:
        radial-gradient(ellipse 46% 7% at center, #fffbdf, transparent),
        radial-gradient(ellipse 7% 46% at center, #fffbdf, transparent),
        radial-gradient(circle, #fff8dc, #ffde9166 23%, transparent 57%);
    opacity: 0.16;
}
@media (max-width: 600px) {
    .tree-scene--right { inset-inline-end: 4px; }
    .tree-scene--left { inset-inline-start: 4px; }
    .tree { opacity: 0.56; }
}
.tree--highlighted { opacity: 1; }
.tree--highlighted img {
    filter: drop-shadow(0 0 2px #fff3cc) drop-shadow(0 0 5px #ffdc82d9) drop-shadow(0 0 12px #ffad4b90);
}
:global(body.holiday-fir-target) { cursor: pointer; }
@media (prefers-reduced-motion: no-preference) {
    .tree { animation: fir-sway 9s ease-in-out infinite; transition: opacity 180ms ease-out; }
    .tree img { transition: filter 180ms ease-out; }
    .star-glow { animation: star-color 12s var(--phase) ease-in-out infinite; }
    .bulb { animation: garland 4.4s var(--phase) ease-in-out infinite; }
    .glint { animation: ornament-glint var(--duration) var(--phase) ease-in-out infinite; }
    .snow { display: block; }
    .snowflake { animation: snow-fall var(--duration) var(--phase) linear infinite; }
}

@keyframes snow-fall {
    0% { transform: translate(0, 0); opacity: 0; }
    18% { opacity: 0.85; }
    55% { transform: translate(calc(var(--drift) * 0.25), 55%); }
    78% { opacity: 0.7; }
    100% { transform: translate(var(--drift), 100%); opacity: 0; }
}
@keyframes star-color {
    0%, 100% { opacity: 0.3; }
    12.5% { opacity: 0.9; }
    34%, 90% { opacity: 0; }
}
@keyframes fir-sway {
    0%, 100% { transform: skewX(0); }
    33% { transform: skewX(-0.8deg); }
    68% { transform: skewX(0.55deg); }
}
@keyframes garland {
    0%, 72%, 100% { opacity: 0.07; transform: translate(-50%, -50%) scale(0.48); }
    28% { opacity: 0.72; transform: translate(-50%, -50%) scale(1.25); }
    48% { opacity: 0.43; transform: translate(-50%, -50%) scale(0.85); }
}
@keyframes ornament-glint {
    0%, 37%, 59%, 100% { opacity: 0.06; transform: translate(-50%, -50%) scale(0.55); }
    48% { opacity: 0.63; transform: translate(-50%, -50%) scale(1); }
}
</style>
