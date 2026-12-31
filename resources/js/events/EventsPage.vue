<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { everySecond, visiblePoll } from '../shared/timers.js';
import GameFrame from '../shared/GameFrame.vue';
import GameTabs from '../shared/GameTabs.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import WorldEventCard from './WorldEventCard.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { money, t } from '../shop/display.js';
import './events.css';

const props = defineProps({ initialPage: { type: Object, required: true } });
const initial = props.initialPage;
const collapsed = ref(false);
const now = ref(initial.serverTime);
const highlighted = ref(null);
const live = ref(new Map());
let clockStart = performance.now();
let serverTime = initial.serverTime;
let countdownTimer;
let pollingTimer;
let highlightTimer;
let polling = false;
const refreshedDeadlines = new Set();
let mounted = true;

const { page, busy, stale, message, follow, mutate, refresh } = useGamePage(initial, {
    valid: (data) => data?.kind === 'events',
    applied(next) {
        live.value = new Map();
        serverTime = next.serverTime;
        clockStart = performance.now();
        now.value = serverTime;
    },
    fallback: t('Не удалось обновить события.'),
});
const choices = {
    events: 'Текущие события',
    events_future: 'Будущие события',
    events_my: 'Мои события',
    influence: 'Влияние',
    activity: 'Активности',
    rewards: 'Подвиги',
};
const periods = { daily: 'Дневные', weekly: 'Недельные' };
const tabs = Object.entries(choices).map(([key, label]) => ({ key, label: t(label), url: eventUrl(key) }));
const cards = computed(() => page.value.cards.map((card) => live.value.has(card.runId)
    ? { ...card, ...live.value.get(card.runId) } : card));

function eventUrl(mode, group) {
    const url = new URL(initial.url);
    url.searchParams.set('mode', mode);
    if (group) url.searchParams.set('group', group);
    return url.href;
}

function favorite(card) {
    const body = new FormData();
    body.set('favorite', card.favorite ? '0' : '1');
    mutate(card.favoriteUrl, body);
}

function highlight() {
    window.clearTimeout(highlightTimer);
    const match = /^#event-run-(\d+)$/.exec(window.location.hash);
    highlighted.value = match ? Number(match[1]) : null;
    if (!match) return;
    nextTick(() => document.getElementById('event-run-' + match[1])?.scrollIntoView({ block: 'center', behavior: 'smooth' }));
    highlightTimer = window.setTimeout(() => { highlighted.value = null; }, 4200);
}

watch(() => page.value.mode, () => {
    collapsed.value = false;
    nextTick(highlight);
});

function tick() {
    now.value = serverTime + Math.floor((performance.now() - clockStart) / 1000);
    if (busy.value || document.hidden) return;
    const expired = cards.value.find((card) => {
        const deadline = card.isActive ? card.endsAt : !card.runId ? card.startsAt : null;
        return deadline && deadline <= now.value && !refreshedDeadlines.has(`${card.id}:${deadline}`);
    });
    if (expired) {
        refreshedDeadlines.add(`${expired.id}:${expired.isActive ? expired.endsAt : expired.startsAt}`);
        refresh();
    }
}

async function poll() {
    if (page.value.mode !== 'events' || busy.value || polling || document.hidden) return;
    const source = page.value;
    polling = true;
    try {
        const response = await fetch(source.stateUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', redirect: 'error' });
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        if (!response.ok) return;
        const data = await response.json();
        if (!mounted || page.value !== source || busy.value || !Array.isArray(data.events)) return;
        if (data.events.length !== source.cards.length || data.events.some((event, index) =>
            event.runId !== source.cards[index].runId || event.stageId !== source.cards[index].stageId)) {
            refresh();
            return;
        }
        live.value = new Map(data.events.map((event) => [event.runId, event]));
    } catch {
        // The next poll can recover without interrupting the page.
    } finally {
        polling = false;
    }
}

onMounted(() => {
    highlight();
    window.addEventListener('hashchange', highlight);
    countdownTimer = everySecond(tick);
    pollingTimer = visiblePoll(poll, 10000);
});
onBeforeUnmount(() => {
    mounted = false;
    window.removeEventListener('hashchange', highlight);
    countdownTimer?.();
    pollingTimer?.();
    window.clearTimeout(highlightTimer);
});
</script>

<template>
    <GameTabs :tabs="tabs" :active="page.mode" :exit="page.exit" @follow="follow" />
    <main class="events-vue" :aria-busy="busy">
        <p v-if="message" role="status" class="events-message">{{ message }}</p>
        <button v-if="stale && !busy" type="button" @click="refresh">{{ t('Обновить') }}</button>

        <GameFrame v-if="page.mode === 'activity'" class="activity-frame">
            <template #header>
                <nav class="event-periods" :aria-label="t('Активности')">
                    <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                        <template v-for="(label, group) in periods" :key="group">
                            <td class="tbl-usi-hdr lc"><b></b></td>
                            <td class="tbl-usi-hdr mbg">
                                <a :aria-current="page.group === group ? 'page' : undefined"
                                   :href="eventUrl('activity', group)" @click="follow($event, eventUrl('activity', group))">{{ t(label) }}</a>
                            </td>
                            <td class="tbl-usi-hdr rc"><b></b></td>
                        </template>
                    </tr></tbody></table>
                </nav>
            </template>
            <div class="activity-toggle">
                <button type="button" class="activity-spoiler-btn" :aria-expanded="!collapsed" aria-controls="event-activities" @click="collapsed = !collapsed">
                    <img :src="collapsed ? '/main/images/flag_red.png' : '/main/images/flag_green.png'" alt="">
                    {{ t(collapsed ? 'Активности' : 'Свернуть') }}
                </button>
            </div>
            <div v-show="!collapsed" id="event-activities" class="store-grid">
                <article v-for="(activity, index) in page.activities" :key="index" class="store-item activity-card" :class="{ 'activity-reward-ready': activity.ready }">
                    <div class="activity-card__top">
                        <div class="activity-card__reward">
                            <ItemIcon class="user-rewards__item-pic" :id="activity.rewardItemId" :image="activity.iconUrl"
                                      :name="activity.title" :href="activity.rewardUrl" :framed="false" />
                            <span class="bpdig">{{ activity.iconCount }}</span>
                        </div>
                        <div class="activity-card__data">
                            <h3>{{ activity.title }}</h3>
                            <table class="activity-card__progress coll w100 p10h p4v brd2-all"><tbody>
                                <tr class="bg_l"><th scope="row">{{ t('Прогресс:') }}</th><td><b class="grnn">{{ activity.progressCurrent }}</b> / {{ activity.progressTotal }}</td></tr>
                                <tr class="bg_l"><th scope="row">{{ t('Бонус:') }}</th><td v-html="activity.bonusHtml ?? t('Нет')"></td></tr>
                            </tbody></table>
                        </div>
                    </div>
                    <div class="tab-content-items activity-card__description" v-html="activity.descriptionHtml"></div>
                </article>
            </div>
        </GameFrame>
        <GameFrame v-else-if="page.mode === 'influence'" :title="t('Влияние на картах')">
            <div class="event-influence-list">
                <p class="event-influence-list__intro">{{ t('Влияние, заработанное вами за участие в событиях.') }}</p>
                <table class="event-influence-table">
                    <thead><tr><th scope="col">{{ t('Карта') }}</th><th scope="col">{{ t('Уровень') }}</th><th scope="col">{{ t('Влияние') }}</th><th scope="col">{{ t('Следующий уровень') }}</th></tr></thead>
                    <tbody>
                        <tr v-for="entry in page.influences" :key="entry.id">
                            <td><a v-if="entry.mapUrl" :href="entry.mapUrl" target="_blank" rel="noopener"><b>{{ entry.name }}</b></a><b v-else>{{ entry.name }}</b></td>
                            <td><img v-if="entry.medal" :src="entry.medal" width="32" height="32" class="event-medal" alt=""> <b>{{ entry.level }}</b></td>
                            <td class="event-influence-table__value">{{ money(entry.points) }}</td>
                            <td align="center">{{ entry.next ? entry.next.name + ' — ' + money(entry.next.required) : t('Максимальный уровень') }}</td>
                        </tr>
                        <tr v-if="!page.influences.length"><td colspan="4" align="center">{{ t('Вы ещё не получали влияние за события.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </GameFrame>
        <div v-else-if="page.mode === 'rewards'" class="events-empty">
            <h2>{{ t('Подвиги') }}</h2><p>{{ t('Раздел находится в разработке.') }}</p>
        </div>
        <div v-else class="world-events">
            <WorldEventCard v-for="card in cards" :key="card.runId ? 'run-' + card.runId : 'event-' + card.id"
                            :card="card" :now="now" :busy="busy || stale"
                            :highlighted="highlighted !== null && highlighted === card.runId" @favorite="favorite" />
            <div v-if="!cards.length" class="events-empty">{{ t(page.mode === 'events_my' ? 'Вы ещё не добавили события в избранное.' : 'В этом разделе пока нет событий.') }}</div>
        </div>
    </main>
</template>

<style>
.events-vue { padding:10px 6px; }
.events-message, .events-empty { text-align:center; color:#685142; }
.events-empty { padding:40px 20px; }
.events-empty h2 { color:#7a3010; font-size:16px; }
.event-periods table { margin-inline:auto; }
.event-periods a { color:#ffe9ba; text-decoration:none; }
.event-periods a[aria-current="page"] { text-decoration:underline; }
.activity-toggle { padding:5px; text-align:center; }
.activity-frame .store-grid { display:flex; flex-wrap:wrap; justify-content:center; gap:12px; margin:0; padding:6px 4px; }
.activity-frame .store-grid .activity-card { width:min(360px, 100%); min-height:150px; margin:0; padding:8px; }
.activity-card__top { display:flex; gap:8px; align-items:flex-start; }
.activity-card__reward { position:relative; flex:none; }
.activity-card__reward .user-rewards__item-pic { display:block; box-sizing:content-box; }
.activity-card__reward img { display:block; width:60px; height:60px; object-fit:contain; }
.activity-card__reward .bpdig { position:absolute; top:auto; bottom:6px; left:6px; pointer-events:none; }
.activity-card__data { flex:1; min-width:0; text-align:center; }
.activity-card__data h3 { margin:0 0 10px; color:darkred; font-size:14px; }
.activity-card__progress :is(th, td) { padding:4px 8px; border-bottom:1px solid #db9f73; }
.activity-card__progress td { width:1%; }
.activity-card__progress tr:first-child td,
.activity-card__progress td:has(> span img) { white-space:nowrap; }
.activity-card__description { margin-top:6px; text-align:left; }
.event-medal { object-fit:contain; vertical-align:middle; }
</style>
