<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Панель Сокровищницы богов сбоку локации. Начальное состояние приходит с сервера (GodTreasuryPanelProps),
// после «Открыть механизм» состояние перечитывается без перезагрузки локации.
const props = defineProps({
    initialPanel: { type: Object, required: true },
    urls: { type: Object, required: true },
    labels: { type: Object, required: true },
    csrf: { type: String, required: true },
});

const panel = ref(props.initialPanel);
const busy = ref(false);
const now = ref(Math.floor(Date.now() / 1000));
const exitForm = ref(null);
let ticker;

const isKeys = computed(() => panel.value.phase === 'keys');
const secondsLeft = computed(() => Math.max(0, panel.value.endsAt - now.value));
const timer = computed(() => [Math.floor(secondsLeft.value / 60), secondsLeft.value % 60]
    .map(n => String(n).padStart(2, '0')).join(':'));
const found = computed(() => panel.value.chestsTotal - panel.value.chestsLeft);
const chestsHereLabel = computed(() => props.labels.chestsHere.split(':count').join(String(panel.value.chestsHere)));

function reloadLocation() {
    window.location.replace(props.urls.location);
}

function modal(message) {
    if (!message) return;
    if (typeof window.top.openGameMessageModal === 'function') {
        window.top.openGameMessageModal({ title: props.labels.title, message });
    } else {
        window.alert(message);
    }
}

async function request(url, method = 'GET') {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const gate = method === 'POST' ? (window.GameActionRequest || window.top.GameActionRequest) : null;
    const response = gate
        ? await gate.request(url, { method, headers, refreshWhenIdle: true })
        : await fetch(url, { method, headers: { ...headers, 'X-CSRF-TOKEN': props.csrf }, credentials: 'same-origin', cache: 'no-store' });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) throw new Error(data?.message || props.labels.failed);
    return data;
}

async function refresh() {
    const data = await request(props.urls.state);
    // Похода больше нет (время вышло, вышли из сокровищницы) — локация должна перерисоваться целиком.
    if (data.panel === null) reloadLocation();
    else panel.value = data.panel;
}

async function act(url, { reload = false } = {}) {
    if (busy.value) return;
    busy.value = true;
    try {
        modal((await request(url, 'POST')).message);
        if (reload) reloadLocation();
        else await refresh();
    } catch (error) {
        modal(error.message || props.labels.failed);
    } finally {
        busy.value = false;
    }
}

function confirmExit() {
    const message = isKeys.value ? props.labels.exitKeys : props.labels.exitHall;
    const form = exitForm.value;
    if (typeof window.top.confirmDungeonExit === 'function') {
        window.top.confirmDungeonExit(form, message, props.labels.exitTitle);
    } else if (window.confirm(message)) {
        HTMLFormElement.prototype.submit.call(form);
    }
}

onMounted(() => {
    ticker = setInterval(() => {
        now.value = Math.floor(Date.now() / 1000);
        if (secondsLeft.value === 0) {
            clearInterval(ticker);
            reloadLocation();
        }
    }, 1000);
});

onBeforeUnmount(() => clearInterval(ticker));
</script>

<template>
    <aside class="gt-panel" :aria-label="labels.title" :aria-busy="busy">
        <div class="gt-panel__head"><span class="gt-panel__name">{{ labels.title }}</span></div>
        <div class="gt-panel__body">
            <div class="gt-panel__timer" role="timer">
                {{ isKeys ? labels.keysTimer : labels.hallTimer }} <b>{{ timer }}</b>
            </div>

            <template v-if="isKeys">
                <div>{{ labels.heldKey }} <b>{{ panel.heldKeyName ?? labels.none }}</b></div>

                <template v-if="panel.sealHere">
                    <div class="gt-panel__seal" :class="{ 'gt-panel__seal--open': panel.sealHere.opened }">
                        <img :src="panel.sealHere.opened ? urls.sealOpen : urls.sealClosed" alt="" width="40" height="40">
                        <div>
                            <b>{{ panel.sealHere.name }}</b><br>
                            {{ panel.sealHere.opened ? labels.sealOpened : labels.sealClosed }}
                        </div>
                    </div>
                    <button v-if="!panel.sealHere.opened" type="button" class="gt-panel__button" :disabled="busy"
                            @click="act(urls.mechanism)">{{ labels.openMechanism }}</button>
                </template>

                <ul class="gt-panel__list">
                    <li v-for="mechanism in panel.mechanisms" :key="mechanism.name" :class="{ 'gt-panel__here': mechanism.here }">
                        <span>{{ mechanism.name }}</span>
                        <span :class="mechanism.opened ? 'gt-panel__open' : 'gt-panel__closed'">
                            {{ mechanism.opened ? labels.opened : labels.closed }}
                        </span>
                    </li>
                </ul>

                <button v-if="panel.onDoor" type="button" class="gt-panel__button" :disabled="busy || !panel.doorOpen"
                        @click="act(urls.hall, { reload: true })">
                    {{ panel.doorOpen ? labels.enterHall : labels.doorLocked }}
                </button>
            </template>

            <template v-else>
                <div>{{ labels.chestsHidden }}</div>
                <div>{{ labels.chestsFound }} <b>{{ found }} / {{ panel.chestsTotal }}</b></div>
                <div v-if="panel.chestsLeft === 0" class="gt-panel__open">{{ labels.allChests }}</div>
                <a v-else-if="panel.chestsHere > 0" class="gt-panel__button gt-panel__chests-here" :href="urls.loot">{{ chestsHereLabel }}</a>
                <div v-else class="gt-panel__closed">{{ labels.noChestsHere }}</div>
            </template>

            <!-- Как кнопка выхода в Колодце (well-panel__actions). -->
            <form ref="exitForm" method="POST" :action="urls.exit" class="gt-panel__exit" @submit.prevent="confirmExit">
                <input type="hidden" name="_token" :value="csrf">
                <b class="butt1 pointer"><b><input type="submit" :value="labels.exit"></b></b>
            </form>
        </div>
    </aside>
</template>

<style>
.gt-panel { float: right; width: 224px; margin: 4px 0 10px 14px; border: 1px solid #a8693f; border-radius: 6px; overflow: hidden;
    background: #f3dfae url('/img/bg/common-bg.png') repeat; color: #5d4530; font-size: 11px; line-height: 1.35;
    box-shadow: 0 2px 6px rgba(72, 31, 10, .3), inset 0 0 0 2px rgba(255, 246, 209, .55); }
.gt-panel__head { padding: 6px 8px 5px; border-bottom: 1px solid #a8693f; background: linear-gradient(to bottom, #fff1c3, #dfb177); text-align: center; }
.gt-panel__name { color: #54230e; font: bold 13px Georgia, 'Times New Roman', serif; }
.gt-panel__body { padding: 8px 9px; display: flex; flex-direction: column; gap: 6px; }
.gt-panel__timer { text-align: center; }
.gt-panel__seal { display: flex; align-items: center; gap: 8px; padding: 4px; border: 1px dashed #c08a59; border-radius: 4px; }
.gt-panel__seal--open img { filter: drop-shadow(0 0 4px #e7b100); }
.gt-panel__list { margin: 0; padding: 0; list-style: none; }
.gt-panel__list li { display: flex; justify-content: space-between; gap: 6px; margin: 0 0 2px; }
.gt-panel__here { font-weight: bold; }
.gt-panel__open { color: #2a7a2a; font-weight: bold; }
.gt-panel__closed { color: #8a5a3a; }
.gt-panel__button { display: block; box-sizing: border-box; width: 100%; padding: 3px 6px; border: 1px solid #7a3d10; border-radius: 3px; cursor: pointer;
    background: linear-gradient(to bottom, #f9d991, #d39a45); color: #3b1a05; font-weight: bold; font-size: 11px; }
.gt-panel__button:disabled { opacity: .55; cursor: default; }
.gt-panel__chests-here { text-align: center; text-decoration: none; }
.gt-panel__exit { display: flex; justify-content: center; margin: 2px 0 4px; }
.gt-panel__exit input { width: 160px; }
@media (max-width: 640px) { .gt-panel { float: none; width: auto; margin: 6px 0; } }
</style>
