<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { everySecond } from '../shared/timers.js';

const { widget } = defineProps({ widget: { type: Object, required: true } });
const translate = window.gameTranslate;
const storageKey = 'worldEventWidgetCollapsed';
const collapsed = ref(isCollapsed());
const activeEvents = shallowRef([]);
const now = ref(Date.now());
let clock = null;

function isCollapsed() {
    try {
        return window.localStorage.getItem(storageKey) === '1';
    } catch {
        return false;
    }
}

function saveCollapsed(event) {
    const nextCollapsed = !event.currentTarget.open;
    if (collapsed.value === nextCollapsed) return;

    collapsed.value = nextCollapsed;
    try {
        window.localStorage.setItem(storageKey, collapsed.value ? '1' : '0');
    } catch {
        // The disclosure still works when storage is unavailable.
    }
}

function setEvents(events) {
    now.value = Date.now();
    activeEvents.value = events.filter(event => event.remaining_seconds > 0).map(event => ({
        ...event,
        deadline: now.value + event.remaining_seconds * 1000,
    }));

    if (activeEvents.value.length > 0) {
        clock ??= everySecond(tick);
    } else {
        stopClock();
    }
}

function stopClock() {
    if (clock === null) return;
    clock();
    clock = null;
}

function tick() {
    now.value = Date.now();
    if (!activeEvents.value.some(event => event.deadline <= now.value)) return;

    activeEvents.value = activeEvents.value.filter(event => event.deadline > now.value);
    if (activeEvents.value.length === 0) stopClock();
    widget.refresh();
}

function updateEvents(event) {
    setEvents(event.detail);
}

function remainingTime(deadline) {
    const totalSeconds = Math.max(0, Math.ceil((deadline - now.value) / 1000));
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const parts = [];

    if (days > 0) parts.push(days + translate('д'));
    if (days > 0 || hours > 0) parts.push(hours + translate('ч'));
    parts.push(minutes + translate('м'), seconds + translate('с'));

    return parts.join(' ');
}

function openWorldEvent(event) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    try {
        window.top.toggleMap(false);
        window.top.toLocation(event.currentTarget.href, true);
        event.preventDefault();
    } catch {
        // The link navigates normally when the game frame is unavailable.
    }
}

onMounted(() => {
    widget.updates.addEventListener('update', updateEvents);
    setEvents(widget.events);
});

onBeforeUnmount(() => {
    widget.updates.removeEventListener('update', updateEvents);
    stopClock();
});
</script>

<template>
    <aside v-if="activeEvents.length" id="world-event-widget" class="world-event-widget"
           aria-labelledby="world-event-widget-heading">
        <details class="world-event-widget__panel" :open="!collapsed" @toggle="saveCollapsed">
            <summary id="world-event-widget-heading" class="world-event-widget__heading">
                {{ translate('Активные события') }}
                <span class="world-event-widget__count"> ({{ activeEvents.length }})</span>
            </summary>

            <ul class="world-event-widget__list" role="list">
                <li v-for="event in activeEvents" :key="event.run_id" class="world-event-widget__event">
                    <div class="world-event-widget__details">
                        <a class="world-event-widget__title" :href="`${widget.pageUrl}#event-run-${event.run_id}`"
                           @click="openWorldEvent">«{{ event.title }}»</a>
                        <div class="world-event-widget__progress" aria-live="polite">
                            {{ translate('Этап') }} {{ event.stage_position }}: {{ event.stage_title }}.
                            {{ event.progress_label }}: {{ event.collected_count }} / {{ event.global_limit }}
                        </div>
                    </div>
                    <div class="world-event-widget__timer">
                        <span class="world-event-widget__timer-label">{{ translate('Осталось:') }}</span>
                        <span class="world-event-widget__timer-value" role="timer">{{ remainingTime(event.deadline) }}</span>
                    </div>
                </li>
            </ul>
        </details>
    </aside>
</template>

<style scoped>
.world-event-widget {
    position: fixed;
    z-index: 100;
    top: 6px;
    right: 20px;
    width: 270px;
    max-height: calc(100vh - 20px);
    box-sizing: border-box;
    overflow-y: auto;
    padding: 7px 9px;
    border: 1px solid rgba(255, 255, 255, .28);
    border-radius: 4px;
    background: rgba(0, 0, 0, .76);
    box-shadow: 0 2px 8px rgba(0, 0, 0, .45);
    color: #fff;
    scrollbar-width: none;
}
.world-event-widget::-webkit-scrollbar { display: none; }
.world-event-widget__heading {
    display: block;
    padding-bottom: 4px;
    border-bottom: 1px solid rgba(255, 255, 255, .3);
    text-align: center;
    cursor: pointer;
    list-style: none;
    user-select: none;
}
.world-event-widget__heading::-webkit-details-marker { display: none; }
.world-event-widget__heading::after {
    content: "";
    display: inline-block;
    width: 6px;
    height: 6px;
    margin-left: 7px;
    border-right: 2px solid currentColor;
    border-bottom: 2px solid currentColor;
    transform: translateY(-2px) rotate(45deg);
    transition: transform .15s;
}
.world-event-widget__heading:focus-visible { outline: 1px solid #ffd88a; outline-offset: 2px; }
.world-event-widget__panel:not([open]) > .world-event-widget__heading {
    padding-bottom: 0;
    border-bottom: 0;
}
.world-event-widget__panel:not([open]) > .world-event-widget__heading::after {
    transform: translateY(1px) rotate(-45deg);
}
.world-event-widget__count { display: none; color: #ffd88a; }
.world-event-widget__panel:not([open]) .world-event-widget__count { display: inline; }
.world-event-widget__list { margin: 0; padding: 0; list-style: none; }
.world-event-widget__event {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-top: 5px;
}
.world-event-widget__event + .world-event-widget__event {
    margin-top: 5px;
    border-top: 1px solid rgba(255, 255, 255, .2);
}
.world-event-widget__details {
    flex: 1 1 auto;
    min-width: 0;
}
.world-event-widget__title {
    display: block;
    overflow: hidden;
    color: #ffd88a;
    font-style: italic;
    text-align: left;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.world-event-widget__progress {
    margin-top: 3px;
    color: #fff;
    font-size: 11px;
    text-align: left;
}
.world-event-widget__timer {
    flex: 0 0 66px;
    box-sizing: border-box;
    padding: 4px 3px;
    border: 1px solid rgba(255, 255, 255, .25);
    border-radius: 3px;
    background: rgba(255, 255, 255, .09);
    color: #fff;
    font-size: 11px;
    font-weight: bold;
    text-align: center;
}
.world-event-widget__timer-label,
.world-event-widget__timer-value { display: block; }
.world-event-widget__timer-label {
    color: #ccc;
    font-size: 10px;
    font-weight: normal;
}
.world-event-widget__timer-value { margin-top: 2px; }
</style>
