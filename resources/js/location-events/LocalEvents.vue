<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { everySecond, visiblePoll } from '../shared/timers.js';

const props = defineProps({
    initialEvents: { type: Array, required: true },
    refreshUrl: { type: String, required: true },
    labels: { type: Object, required: true },
});

const events = shallowRef(props.initialEvents);
const now = ref(Date.now());
const open = ref(false);
const root = ref(null);
const active = computed(() => events.value.filter(event => Date.parse(event.ends_at) > now.value));

const controller = new AbortController();
let busy = false;
let dirty = false;
let debounce = null;
let clock = null;
let fallback = null;
// Номер локации: ответ, запрошенный до перехода, к новой локации не применяем.
let locationVersion = 0;
let loadedVersion = 0;

function remaining(event) {
    const seconds = Math.max(0, Math.ceil((Date.parse(event.ends_at) - now.value) / 1000));
    const hours = Math.floor(seconds / 3600);
    return (hours ? `${hours}:` : '') + String(Math.floor(seconds / 60) % 60).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
}

// Метки «Предмет события» на карточках лута (разметка лута не наша — работаем с DOM).
function markItems() {
    document.querySelectorAll('[data-location-event-item]').forEach((marker) => {
        const event = active.value.find(item => item.run_id === Number(marker.dataset.eventRun)
            && item.item_ids.includes(Number(marker.dataset.itemId)));
        marker.hidden = !event;
        marker.closest('.loot-card')?.classList.toggle('loot-card--event', Boolean(event));
        if (event) {
            marker.textContent = `⚑ ${props.labels.item}`;
            marker.title = event.title + (event.limit_reached ? ` — ${props.labels.limit}` : '');
            marker.href = event.url;
        }
    });
}

async function refresh() {
    if (controller.signal.aborted) return;
    if (busy) {
        dirty = true;
        return;
    }
    busy = true;
    const version = locationVersion;
    try {
        const response = await fetch(props.refreshUrl, {
            credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal,
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (version !== locationVersion) return;
        events.value = data.events;
        loadedVersion = version;
        now.value = Date.now();
        // После перехода лут перерисован — метки ставим заново, даже если события те же.
        nextTick(markItems);
    } catch (error) {
        if (error.name === 'AbortError') return;
        // События старой локации на новой не показываем.
        if (loadedVersion !== locationVersion) events.value = [];
        console.warn('Local events refresh failed', error);
    } finally {
        busy = false;
        if (dirty) {
            dirty = false;
            schedule();
        }
    }
}

function schedule() {
    window.clearTimeout(debounce);
    if (!controller.signal.aborted) debounce = window.setTimeout(refresh, 150);
}

// Переход по локации: старый список держим до ответа сервера, чтобы лента не мигала.
function onArrived() {
    locationVersion++;
    refresh();
}

function onDocumentClick(event) {
    if (!root.value?.contains(event.target)) open.value = false;
}

function onKeydown(event) {
    if (event.key !== 'Escape' || !open.value) return;
    open.value = false;
    if (root.value?.contains(document.activeElement)) document.activeElement.blur();
}

// Метки пересчитываем при смене состава событий, а не на каждом тике таймера.
watch(() => JSON.stringify(active.value.map(event => [event.run_id, event.item_ids, event.limit_reached])), () => nextTick(markItems));
watch(() => active.value.length, (count) => { if (!count) open.value = false; });

onMounted(() => {
    const { signal } = controller;
    window.addEventListener('location-scene:arrived', onArrived, { signal });
    window.addEventListener('focus', schedule, { signal });
    document.addEventListener('click', onDocumentClick, { signal });
    document.addEventListener('keydown', onKeydown, { signal });
    try { window.top.addEventListener('world-event-state-changed', schedule, { signal }); } catch { /* другой origin */ }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', markItems, { once: true, signal });
    else markItems();
    clock = everySecond(() => { now.value = Date.now(); });
    fallback = visiblePoll(refresh, 30000);
});

onBeforeUnmount(() => {
    controller.abort();
    clock?.();
    fallback?.();
    window.clearTimeout(debounce);
});
</script>

<template>
    <div v-if="active.length" ref="root" class="event-beacon" :class="{ 'is-open': open }" data-event-beacon>
        <button type="button" class="event-beacon__button" :aria-expanded="String(open)" aria-controls="event-beacon-panel"
                @click="open = !open">
            <span class="event-beacon__ribbon">
                <span class="event-beacon__flag" aria-hidden="true">⚑</span>
                <span class="event-beacon__label">{{ labels.label }}</span>
                <span class="event-beacon__count">{{ active.length }}</span>
            </span>
        </button>

        <section id="event-beacon-panel" class="event-beacon__panel event-tip local-events" :aria-label="labels.heading">
            <!-- Оформление как у подсказки предмета (#artifact_alt), только шире -->
            <table class="event-tip__table" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                <tr>
                    <td class="event-tip__tl"></td>
                    <td class="event-tip__t"><b>{{ labels.heading }}</b></td>
                    <td class="event-tip__tr"></td>
                </tr>
                <tr>
                    <td class="event-tip__l"></td>
                    <td class="event-tip__body">
                        <div v-for="(event, index) in active" :key="event.run_id" class="local-event"
                             :class="{ 'event-tip__row--dark': index % 2 === 1 }">
                            <div class="local-event__body">
                                <a class="local-event__title" :href="event.url">⚑ {{ event.title }}</a>
                                <div>{{ event.instruction }} {{ event.targets }}</div>
                                <div class="local-event__progress">{{ labels.global }} <b>{{ event.global }}/{{ event.global_limit }}</b>
                                    <span> · {{ labels.personal }} <b>{{ event.personal }}/{{ event.player_limit }}</b></span>
                                </div>
                                <div v-if="event.limit_reached" class="local-event__limit">{{ labels.limit }}</div>
                            </div>
                            <div class="local-event__timer">{{ labels.remaining }}<br><b>{{ remaining(event) }}</b></div>
                        </div>
                    </td>
                    <td class="event-tip__r"></td>
                </tr>
                <tr>
                    <td class="event-tip__bl"></td>
                    <td class="event-tip__b"></td>
                    <td class="event-tip__br"></td>
                </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
