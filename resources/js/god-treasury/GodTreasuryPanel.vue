<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { everySecond } from '../shared/timers.js';
import GodTreasurySeal from './GodTreasurySeal.vue';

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
const openedSeals = computed(() => panel.value.mechanisms.filter(mechanism => mechanism.opened).length);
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
    ticker = everySecond(() => {
        now.value = Math.floor(Date.now() / 1000);
        if (secondsLeft.value === 0) {
            ticker?.();
            reloadLocation();
        }
    });
});

onBeforeUnmount(() => ticker?.());
</script>

<template>
    <aside class="gt-panel" :aria-label="labels.title">
        <header class="gt-panel__head">
            <span class="gt-panel__sigil" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10.5" /><path d="M8 5h8l-8 14h8z" /><path d="M12 12v-4M10 8.5c1-1.6 3-1.6 4 0" /></svg>
            </span>
            <span class="gt-panel__name">{{ labels.title }}</span>
        </header>

        <div class="gt-panel__body">
            <!-- Медальон с таймером: когда остаётся меньше минуты, цифры краснеют (без мигания). -->
            <div class="gt-panel__timer" :class="{ 'gt-panel__timer--low': secondsLeft < 60 }" role="timer">
                <span class="gt-panel__timer-label">{{ isKeys ? labels.keysTimer : labels.hallTimer }}</span>
                <span class="gt-panel__timer-value">{{ timer }}</span>
            </div>

            <template v-if="isKeys">
                <div class="gt-panel__key" :class="{ 'gt-panel__key--held': panel.heldKeyName }">
                    <span class="gt-panel__key-slot" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="7.5" cy="12" r="4" /><path d="M11.5 12H21M17 12v3.5M20 12v2.5" /></svg>
                    </span>
                    <span class="gt-panel__key-text">
                        <span class="gt-panel__caption">{{ labels.heldKey }}</span>
                        <b>{{ panel.heldKeyName ?? labels.noKey }}</b>
                    </span>
                </div>

                <div v-if="panel.sealHere" class="gt-panel__here-seal" :class="{ 'gt-panel__here-seal--open': panel.sealHere.opened }">
                    <img :src="panel.sealHere.opened ? urls.sealOpen : urls.sealClosed" alt="" width="44" height="44">
                    <div>
                        <b>{{ panel.sealHere.name }}</b>
                        <span>{{ panel.sealHere.opened ? labels.sealOpened : labels.sealClosed }}</span>
                    </div>
                </div>
                <template v-if="panel.sealHere && !panel.sealHere.opened">
                    <p class="gt-panel__hint">{{ labels.sealHint }}</p>
                </template>

                <section class="gt-panel__section" :aria-label="labels.seals">
                    <div class="gt-panel__section-head">
                        <span>{{ labels.seals }}</span>
                        <b>{{ openedSeals }} / {{ panel.mechanisms.length }}</b>
                    </div>
                    <progress class="gt-panel__progress" :value="openedSeals" :max="panel.mechanisms.length || 1" :aria-label="labels.seals" />
                    <ul class="gt-panel__seals">
                        <li v-for="mechanism in panel.mechanisms" :key="mechanism.name" class="gt-panel__seal-tile"
                            :class="{ 'gt-panel__seal-tile--open': mechanism.opened, 'gt-panel__seal-tile--here': mechanism.here }">
                            <img :src="mechanism.opened ? urls.sealOpen : urls.sealClosed" alt="" width="34" height="34">
                            <span class="gt-panel__seal-name">{{ mechanism.name }}</span>
                            <span class="gt-panel__seal-state">{{ mechanism.opened ? labels.opened : labels.closed }}</span>
                        </li>
                    </ul>
                </section>

                <button v-if="panel.onDoor" type="button" class="gt-panel__button gt-panel__button--door" :disabled="busy || !panel.doorOpen"
                        @click="act(urls.hall, { reload: true })">
                    {{ panel.doorOpen ? labels.enterHall : labels.doorLocked }}
                </button>
            </template>

            <template v-else>
                <p class="gt-panel__hint">{{ labels.chestsHidden }}</p>
                <section class="gt-panel__section" :aria-label="labels.chests">
                    <div class="gt-panel__section-head">
                        <span>{{ labels.chestsFound }}</span>
                        <b>{{ found }} / {{ panel.chestsTotal }}</b>
                    </div>
                    <progress class="gt-panel__progress" :value="found" :max="panel.chestsTotal || 1" :aria-label="labels.chests" />
                </section>
                <div v-if="panel.chestsLeft === 0" class="gt-panel__note gt-panel__note--done" role="status">{{ labels.allChests }}</div>
                <a v-else-if="panel.chestsHere > 0" class="gt-panel__button gt-panel__button--door" :href="urls.loot">{{ chestsHereLabel }}</a>
                <div v-else class="gt-panel__note">{{ labels.noChestsHere }}</div>
            </template>

            <!-- Как кнопка выхода в Колодце (well-panel__actions). -->
            <form ref="exitForm" method="POST" :action="urls.exit" class="gt-panel__exit" @submit.prevent="confirmExit">
                <input type="hidden" name="_token" :value="csrf">
                <b class="butt1 pointer"><b><input type="submit" :value="labels.exit"></b></b>
            </form>
        </div>
    </aside>
    <!-- После панели в разметке: обе плавают справа, поэтому печать встаёт слева от панели. -->
    <GodTreasurySeal v-if="isKeys && panel.sealHere" :src="panel.sealHere.opened ? urls.sealOpenLarge : urls.sealClosedLarge"
                     :name="panel.sealHere.name" :label="labels.openMechanism" :opened="panel.sealHere.opened" :busy="busy"
                     @activate="act(urls.mechanism)" />
</template>

<style>
.gt-panel {
    --gt-gold: #e7b44a; --gt-gold-deep: #a8693f; --gt-ink: #5d4530; --gt-brown: #54230e; --gt-ok: #2f7d32;
    float: right; width: 232px; margin: 4px 0 10px 14px; border: 1px solid var(--gt-gold-deep); border-radius: 8px; overflow: hidden;
    background: #f3dfae url('/img/bg/common-bg.png') repeat; color: var(--gt-ink); font-size: 11px; line-height: 1.35;
    box-shadow: 0 3px 10px rgba(72, 31, 10, .35), inset 0 0 0 2px rgba(255, 246, 209, .6);
}
.gt-panel__head {
    display: flex; align-items: center; justify-content: center; gap: 6px; padding: 7px 8px 6px;
    border-bottom: 1px solid var(--gt-gold-deep); background: linear-gradient(to bottom, #fff4cf, #e2b678 60%, #cf9a58);
    box-shadow: inset 0 -1px 0 rgba(255, 244, 207, .7);
}
.gt-panel__sigil svg { display: block; width: 18px; height: 18px; fill: none; stroke: var(--gt-brown); stroke-width: 1.6; stroke-linejoin: round; stroke-linecap: round; }
.gt-panel__name { color: var(--gt-brown); font: bold 13px Georgia, 'Times New Roman', serif; letter-spacing: .3px; text-shadow: 0 1px 0 rgba(255, 244, 207, .8); }
.gt-panel__body { padding: 9px; display: flex; flex-direction: column; gap: 8px; }

.gt-panel__timer {
    display: flex; flex-direction: column; align-items: center; padding: 6px 4px 7px; border-radius: 6px;
    background: radial-gradient(ellipse at 50% 0%, #fff7dc, #ecd09a 70%); border: 1px solid #c99a5e;
    box-shadow: inset 0 0 0 1px rgba(255, 250, 230, .7), 0 1px 2px rgba(72, 31, 10, .2);
}
.gt-panel__timer-label { font-size: 10px; text-transform: uppercase; letter-spacing: .6px; color: #8a5a3a; }
.gt-panel__timer-value { font: bold 22px/1.1 Georgia, 'Times New Roman', serif; color: var(--gt-brown); font-variant-numeric: tabular-nums; transition: color .3s; }
.gt-panel__timer--low .gt-panel__timer-value { color: #b3261e; }

.gt-panel__key { display: flex; align-items: center; gap: 8px; padding: 5px 6px; border: 1px dashed #c08a59; border-radius: 6px; background: rgba(255, 248, 225, .45); }
.gt-panel__key-slot { flex: none; display: grid; place-items: center; width: 30px; height: 30px; border-radius: 50%; background: #e9d3a6; border: 1px solid #c08a59; }
.gt-panel__key-slot svg { width: 18px; height: 18px; fill: none; stroke: #a88a66; stroke-width: 2; stroke-linecap: round; }
.gt-panel__key--held { border-style: solid; border-color: var(--gt-gold); background: rgba(255, 236, 170, .55); }
.gt-panel__key--held .gt-panel__key-slot { background: radial-gradient(circle, #fff3c4, #e7b44a); border-color: #b07a2a; box-shadow: 0 0 6px rgba(231, 180, 74, .8); }
.gt-panel__key--held .gt-panel__key-slot svg { stroke: #6b3a0c; }
.gt-panel__key-text { display: flex; flex-direction: column; min-width: 0; }
.gt-panel__caption { font-size: 10px; color: #8a5a3a; }

.gt-panel__here-seal { display: flex; align-items: center; gap: 8px; padding: 5px 6px; border-radius: 6px; border: 1px solid #c08a59; background: rgba(255, 248, 225, .55); }
.gt-panel__here-seal div { display: flex; flex-direction: column; }
.gt-panel__here-seal--open { border-color: var(--gt-gold); }
.gt-panel__here-seal--open img { filter: drop-shadow(0 0 5px #e7b100); }

.gt-panel__section { display: flex; flex-direction: column; gap: 5px; }
.gt-panel__section-head { display: flex; justify-content: space-between; align-items: baseline; font: bold 11px Georgia, 'Times New Roman', serif; color: var(--gt-brown); }

/* Своя шкала: appearance: none + отдельные правила для WebKit и Firefox. */
.gt-panel__progress {
    --gt-bar-radius: 1e5px;
    appearance: none; border: 0 solid; overflow: clip; display: block; width: 100%; height: 7px;
    border-radius: var(--gt-bar-radius); background: #d9bd8a; box-shadow: inset 0 1px 2px rgba(72, 31, 10, .35);
}
.gt-panel__progress::-webkit-progress-bar { background: transparent; }
.gt-panel__progress::-webkit-progress-value { background: linear-gradient(to right, #c98a2c, #f6d77a); border-radius: var(--gt-bar-radius); transition: inline-size .4s; }
.gt-panel__progress::-moz-progress-bar { background: linear-gradient(to right, #c98a2c, #f6d77a); border-radius: var(--gt-bar-radius); }

.gt-panel__seals { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; margin: 0; padding: 0; list-style: none; }
.gt-panel__seal-tile {
    display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 5px 3px 4px; text-align: center;
    border: 1px solid #c9a774; border-radius: 6px; background: rgba(233, 211, 166, .5); transition: background-color .3s, border-color .3s;
}
.gt-panel__seal-tile img { filter: grayscale(.7) opacity(.75); transition: filter .3s; }
.gt-panel__seal-name { font-size: 10px; line-height: 1.2; color: var(--gt-ink); }
.gt-panel__seal-state { font-size: 9px; text-transform: uppercase; letter-spacing: .4px; color: #8a5a3a; }
.gt-panel__seal-tile--open { border-color: var(--gt-gold); background: linear-gradient(to bottom, rgba(255, 243, 196, .9), rgba(240, 206, 130, .7)); }
.gt-panel__seal-tile--open img { filter: drop-shadow(0 0 4px #e7b100); }
.gt-panel__seal-tile--open .gt-panel__seal-state { color: var(--gt-ok); font-weight: bold; }
.gt-panel__seal-tile--here { outline: 2px solid #b07a2a; outline-offset: -1px; }

.gt-panel__button {
    display: block; box-sizing: border-box; width: 100%; padding: 5px 6px; border: 1px solid #7a3d10; border-radius: 4px; cursor: pointer;
    background: linear-gradient(to bottom, #fbe2a3, #d6a04c); color: #3b1a05; font: bold 11px Georgia, 'Times New Roman', serif;
    text-align: center; text-decoration: none; box-shadow: inset 0 1px 0 rgba(255, 250, 230, .8), 0 1px 2px rgba(72, 31, 10, .3);
    transition: filter .2s, box-shadow .2s;
}
.gt-panel__button:hover:not(:disabled) { filter: brightness(1.06); }
.gt-panel__button:focus-visible { outline: 2px solid var(--gt-brown); outline-offset: 2px; }
.gt-panel__button:disabled { opacity: .55; cursor: default; filter: grayscale(.4); }
.gt-panel__button--door:not(:disabled) {
    padding: 7px 6px; font-size: 12px; border-color: #8a4a12;
    background: linear-gradient(to bottom, #fff0b8, #efc05a 55%, #c98a2c);
    box-shadow: inset 0 1px 0 rgba(255, 250, 230, .9), 0 0 8px rgba(231, 180, 74, .75);
}

.gt-panel__hint { margin: 0; text-align: center; font-style: italic; }
.gt-panel__note { text-align: center; color: #8a5a3a; }
.gt-panel__note--done { color: var(--gt-ok); font-weight: bold; }
.gt-panel__exit { display: flex; justify-content: center; margin: 2px 0 2px; }
.gt-panel__exit input { width: 170px; }
@media (max-width: 640px) { .gt-panel { float: none; width: auto; margin: 6px 0; } }
</style>
