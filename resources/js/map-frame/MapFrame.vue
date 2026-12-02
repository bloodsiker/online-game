<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import MapCell from './MapCell.vue';
import { useLivePlayers, WALK_MS } from './useLivePlayers.js';
import { mapSharing } from './mapSharing.js';

const props = defineProps({ page: { type: Object, required: true } });
const { grid, viewerId, labels } = props.page;
const origin = window.location.origin;
const sharing = mapSharing(props.page);

const locationIds = new Set((grid?.rows ?? []).flat().filter(Boolean).map((cell) => cell.id));
const hasCell = (id) => locationIds.has(Number(id));
// Цвета областей карты (классы a{id}) — из данных сетки.
function installAreaStyles() {
    const style = document.createElement('style');
    style.textContent = Object.entries(grid?.areas ?? {})
        .map(([id, color]) => `.a${id}{background-color:${color};margin:0;padding:0;border-spacing:0}`).join('');
    document.head.appendChild(style);
}

const marker = ref(0);
const arriving = ref(0);
const selfWalker = ref(null);
const marked = ref(new Set());
let hideOthers = props.page.hideOtherPlayers;

function pageRect(id, prefix = 'u') {
    const element = document.getElementById(prefix + id);
    if (!element) return null;
    const rect = element.getBoundingClientRect();
    return { x: rect.left + window.scrollX, y: rect.top + window.scrollY, w: rect.width, h: rect.height };
}

function cellCenter(id) {
    const rect = pageRect(id, 'l');
    return rect ? { x: rect.x + rect.w / 2, y: rect.y + rect.h / 2 } : null;
}

const live = useLivePlayers({
    viewerId, relations: props.page.relations, labels, locale: props.page.locale, cellCenter, hasCell,
});

// ---- Камера: плавно едет за маркером той же кривой, что и кольцо; ручная прокрутка её прерывает ----
const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
let cameraFrame = 0;
const stopCamera = () => {
    if (cameraFrame) cancelAnimationFrame(cameraFrame);
    cameraFrame = 0;
};

function centerOn(id, smooth = true) {
    const element = document.getElementById(`u${id}`);
    if (!element) return;
    const rect = element.getBoundingClientRect();
    const root = document.scrollingElement || document.documentElement;
    const fromX = window.scrollX;
    const fromY = window.scrollY;
    const toX = Math.min(Math.max(0, root.scrollWidth - window.innerWidth), Math.max(0, fromX + rect.left + rect.width / 2 - window.innerWidth / 2));
    const toY = Math.min(Math.max(0, root.scrollHeight - window.innerHeight), Math.max(0, fromY + rect.top + rect.height / 2 - window.innerHeight / 2));

    stopCamera();
    if (!smooth || reducedMotion || (Math.abs(toX - fromX) < 1 && Math.abs(toY - fromY) < 1)) {
        window.scrollTo(toX, toY);
        return;
    }
    const start = performance.now();
    const step = (now) => {
        const t = Math.min(1, (now - start) / WALK_MS);
        const k = easeInOut(t);
        window.scrollTo(fromX + (toX - fromX) * k, fromY + (toY - fromY) * k);
        cameraFrame = t < 1 ? requestAnimationFrame(step) : 0;
    };
    cameraFrame = requestAnimationFrame(step);
}

// ---- Свой персонаж: кольцо плавно переезжает в новую клетку ----
let selfTimer = null;
function finishSelfMove() {
    window.clearTimeout(selfTimer);
    selfWalker.value = null;
    arriving.value = 0;
}

async function placeMarker(id, { animate }) {
    const from = marker.value;
    finishSelfMove();
    const a = animate && from > 0 && from !== id ? pageRect(from) : null;
    marker.value = id;
    await nextTick();
    const b = pageRect(id);
    if (a && b) {
        selfWalker.value = { w: a.w, h: a.h, x: a.x, y: a.y };
        arriving.value = id;
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (selfWalker.value) Object.assign(selfWalker.value, { x: b.x + (b.w - a.w) / 2, y: b.y + (b.h - a.h) / 2 });
        }));
        selfTimer = window.setTimeout(finishSelfMove, WALK_MS);
    }
    centerOn(id, animate);
}

function goHome() {
    window.location.href = props.page.homeUrl;
}

function storedLocation() {
    try { return window.localStorage.getItem('lid'); } catch { return null; }
}

function onLocationChanged(id) {
    const previous = storedLocation();
    try { window.localStorage.setItem('lid', String(id)); } catch { /* приватный режим */ }
    if (hasCell(id)) {
        placeMarker(id, { animate: true });
        return;
    }
    // Своей позиции на карте нет: без ?s= — возвращаемся на карту игрока; на чужой карте — только при реальном переходе.
    if (!props.page.explicitSlug || (previous !== null && previous !== String(id))) goHome();
}

// ---- Якорь #id или #id1-id2: подсветка клеток (переходы между картами ведут на клетку входа) ----
function markFromHash() {
    const ids = window.location.hash.slice(1).split('-').map(Number).filter((id) => id > 0 && hasCell(id));
    marked.value = new Set(ids);
    if (ids.length) nextTick(() => document.getElementById(`l${ids.at(-1)}`)?.scrollIntoView({ block: 'center', inline: 'center' }));
}

function onMessage(event) {
    if (event.origin !== origin || !event.data) return;
    const { data } = event;
    if (data.currentLocationId !== undefined) {
        onLocationChanged(Number(data.currentLocationId));
    } else if (data.type === 'onlinePresenceSnapshot') {
        live.applySnapshot(!hideOthers && Array.isArray(data.users) ? data.users : []);
    } else if (data.type === 'mapPlayersVisibility' && props.page.liveMap && Number(data.mapId) === props.page.liveMap.id) {
        // Переключено шестерёнкой в оболочке — применяем сразу, без перезагрузки фрейма.
        hideOthers = Boolean(data.hidden);
        window.liveMapInfo.hidden = hideOthers;
        live.clear();
        if (!hideOthers) window.top.postMessage({ type: 'requestOnlinePresence' }, origin);
    }
}

installAreaStyles();

onMounted(() => {
    // Оболочка читает эти значения после загрузки фрейма (шестерёнка и кнопка публичной карты).
    window.liveMapInfo = props.page.liveMap ? { ...props.page.liveMap, hidden: hideOthers } : null;
    window.liveMapSlug = props.page.mapSlug;

    window.addEventListener('message', onMessage);
    window.addEventListener('hashchange', markFromHash);
    ['wheel', 'touchstart', 'mousedown', 'keydown'].forEach((type) => window.addEventListener(type, stopCamera, { passive: true }));

    const start = props.page.locationId;
    if (window.location.hash) markFromHash();
    if (start > 0 && hasCell(start)) placeMarker(start, { animate: false });
    else if (start > 0 && grid && !props.page.explicitSlug) goHome();

    if (viewerId > 0 && window.top !== window) {
        if (window.frameElement?.id === 'map-frame') window.top.postMessage({ type: 'mapPlayersInfo' }, origin);
        try { window.top.postMessage({ type: 'requestOnlinePresence' }, origin); } catch { /* другой origin */ }
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('message', onMessage);
    window.removeEventListener('hashchange', markFromHash);
    ['wheel', 'touchstart', 'mousedown', 'keydown'].forEach((type) => window.removeEventListener(type, stopCamera));
    stopCamera();
    finishSelfMove();
});
</script>

<template>
    <table v-if="grid" :width="grid.width" cellspacing="1" cellpadding="0" id="m0" class="maptable">
        <tbody>
        <tr v-if="page.showHeader"><th :colspan="grid.columns" class="t0" align="left"></th></tr>
        <tr v-for="(row, rowIndex) in grid.rows" :key="rowIndex">
            <td v-for="(cell, columnIndex) in row" :key="cell ? cell.id : `e${columnIndex}`" width="48" height="48"
                :colspan="cell?.colspan > 1 ? cell.colspan : null" :rowspan="cell?.rowspan > 1 ? cell.rowspan : null">
                <MapCell v-if="cell" :cell="cell" :marker="marker === cell.id" :arriving="arriving === cell.id"
                         :marked="marked.has(cell.id)" :counter="live.counters.value.get(cell.id) ?? null"
                         :share-url="sharing.link(cell.id)" :share-label="labels.share" @share="sharing.share" />
                <div v-else-if="grid.emptyAreas?.[rowIndex]?.[columnIndex]"
                     :class="`a${grid.emptyAreas[rowIndex][columnIndex]} map-empty-area-fill`" aria-hidden="true"></div>
            </td>
        </tr>
        <tr><th :colspan="grid.columns" class="t0" align="left"></th></tr>
        </tbody>
    </table>
    <p v-else style="color:#706258; text-align:center; padding:20px;">{{ labels.notInDungeon }}</p>

    <Teleport to="body">
        <div v-for="walker in live.walkers" :key="walker.key"
             :class="['live-walker', walker.group !== 'other' ? `live-${walker.group}` : null]"
             :style="{ transform: `translate(${walker.x}px, ${walker.y}px)` }"></div>
        <div v-if="selfWalker" class="live-self-walker"
             :style="{ width: `${selfWalker.w}px`, height: `${selfWalker.h}px`, transform: `translate(${selfWalker.x}px, ${selfWalker.y}px)` }"></div>
    </Teleport>
</template>
