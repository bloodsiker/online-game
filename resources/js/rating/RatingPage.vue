<script setup>
import { computed, nextTick, ref } from 'vue';
import GameFrame from '../shared/GameFrame.vue';
import GameButton from '../shared/GameButton.vue';
import AuctionPagination from '../auction/AuctionPagination.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';

const props = defineProps({ initialPage: { type: Object, required: true } });
const nick = ref('');
const searching = ref(false);
const fallback = t('Не удалось загрузить рейтинг.');
const appliedRatingType = ref(props.initialPage.rating.type);
const { page, busy, message, notice, follow, navigate } = useGamePage(props.initialPage, {
    valid: (data) => data?.kind === 'rating',
    applied(next) {
        if (next.rating.type !== appliedRatingType.value) {
            appliedRatingType.value = next.rating.type;
            nextTick(() => {
                const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
                window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
            });
            return;
        }

        const entry = next.rating.entries.find((row) => highlighted(row, next));
        if (entry) nextTick(() => document.getElementById(`pr-${entry.userId}`)?.scrollIntoView({ block: 'nearest' }));
    },
    fallback,
});
const rating = computed(() => page.value.rating);
const pagination = computed(() => {
    const p = rating.value.pagination;
    const pages = {};
    for (let i = p.pageFrom; i <= p.pageTo; i++) pages[i] = p.urls[i];
    return { pages, current: p.currentPage, last: p.lastPage, firstUrl: p.urls[1], lastUrl: p.urls[p.lastPage],
        previous: p.previousPageUrl, next: p.nextPageUrl };
});
const menu = computed(() => {
    let previous;
    return rating.value.menu.map((item) => {
        const group = item.isSkill ? (item.skillGroup === 'peaceful' ? 'Мирные навыки' : 'Боевые навыки')
            : item.key.startsWith('influence_') ? 'Влияние' : item.key.startsWith('boss_') ? 'Боссы' : null;
        const heading = group === previous ? null : group;
        previous = group;
        return { ...item, heading, url: urlFor(item.key) };
    });
});

function urlFor(type, params = {}) {
    const url = new URL(page.value.url);
    url.search = new URLSearchParams({ type, ...params });
    return url.href;
}

function highlighted(entry, data = page.value) {
    return entry.userName.toLowerCase() === data.highlight.toLowerCase();
}

async function search(name) {
    name = name.trim();
    if (!name || searching.value || busy.value) return;
    const source = page.value;
    const url = new URL(source.searchUrl);
    url.search = new URLSearchParams({ nick: name, type: source.rating.type });
    searching.value = true;
    notice('');
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const result = await response.json();
        if (page.value !== source || busy.value) return;
        if (!response.ok || result.error || !result.page) throw new Error(result.error || fallback);
        navigate(urlFor(source.rating.type, { page: result.page, highlight: name }));
    } catch (error) {
        if (page.value === source) notice(error.message || fallback, true);
    } finally {
        searching.value = false;
    }
}

function chat(type, name) {
    for (const frame of new Set([window.parent, window.top])) {
        try {
            const target = frame.document.querySelector('#bottom-frame') ??
                frame.document.querySelector('#chat-frame')?.contentDocument?.querySelector('#bottom-frame');
            if (target?.contentWindow) {
                target.contentWindow.postMessage({ type, name }, window.location.origin);
                return;
            }
        } catch { /* Try the next frame. */ }
    }
}

function openPlayer(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=930,height=700,resizable=yes,scrollbars=yes');
}
</script>

<template>
    <div class="rating-vue" :aria-busy="busy || searching">
        <aside>
            <GameFrame :title="t('Рейтинги')">
                <nav class="rating-menu" :aria-label="t('Рейтинги')">
                    <template v-for="item in menu" :key="item.key">
                        <b v-if="item.heading" class="rating-heading">{{ t(item.heading) }}</b>
                        <a :href="item.url" :aria-current="item.isActive ? 'page' : undefined" @click="follow($event, item.url)">
                            <img src="/img/icon/users-arrow.gif" alt=""> {{ item.title }}
                        </a>
                    </template>
                </nav>
            </GameFrame>
        </aside>
        <main>
            <GameFrame :title="rating.title">
                <div class="rating-body">
                    <AuctionPagination class="rating-top-pagination" :pagination="pagination" @follow="follow">
                        <template #controls>
                            <form class="rating-search" @submit.prevent="search(nick)">
                                <label for="rating-nick">{{ t('Найти игрока') }}:</label>
                                <input id="rating-nick" v-model="nick" class="brd dbgl" required>
                                <GameButton label="Поиск" small type="submit" :disabled="busy || searching" />
                                <GameButton label="Найти себя" small :disabled="busy || searching" @press="search(rating.currentUserName)" />
                            </form>
                        </template>
                    </AuctionPagination>
                    <p v-if="message" role="status">{{ message }}</p>
                    <div class="rating-table-wrap" role="region" tabindex="0" :aria-label="rating.title">
                        <table class="user-rating" cellspacing="0" cellpadding="0">
                            <thead><tr><th scope="col">№</th><th scope="col">{{ t('Ник игрока') }}</th><th scope="col">{{ rating.columnName }}</th></tr></thead>
                            <tbody>
                                <tr v-for="(entry, index) in rating.entries" :id="`pr-${entry.userId}`" :key="entry.userId"
                                    :class="{ bg_l: index % 2, bg_l3: highlighted(entry) }">
                                    <td class="rating-number">{{ entry.position }}</td>
                                    <td>
                                        <button type="button" class="rating-plain-button" :title="t('Приватное сообщение')" :aria-label="t('Приватное сообщение')"
                                                @click="chat('insertPrivate', entry.userName)"><img src="/img/icon/users-arrow.gif" alt="" width="12" height="10"></button>
                                        <img v-if="entry.clanIconUrl" :src="entry.clanIconUrl" :alt="entry.clanName" :title="entry.clanName" width="13" height="13">
                                        <button type="button" class="rating-plain-button rating-name" :title="t('Персональное сообщение')"
                                                @click="chat('insertName', entry.userName)">{{ entry.userName }} [{{ entry.level }}]</button>
                                        <a :href="`${page.infoBase}/${entry.userId}`" target="_blank" rel="noopener"
                                           :title="t('Информация о персонаже')" @click="openPlayer"><img src="/img/icon/player_info.gif" :alt="t('Информация о персонаже')"></a>
                                    </td>
                                    <td class="rating-number">{{ entry.value }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AuctionPagination :pagination="pagination" @follow="follow" />
                </div>
            </GameFrame>
        </main>
    </div>
</template>

<style>
.rating-vue { display:grid; grid-template-columns: minmax(160px, 22%) minmax(0, 1fr); font: 11px Tahoma, sans-serif; }
.rating-vue .rating-body { padding: 4px 6px; }
.rating-vue .rating-menu a { display:block; padding:4px 5px; color:#775d42; font-weight:bold; text-decoration:none; }
.rating-vue .rating-menu a[aria-current="page"] { background:url('/img/bg/table/c-fon-n-s.gif'); border-block:1px solid #d4a182; }
.rating-vue .rating-heading { display:block; margin-block-start:22px; padding:5px 8px 3px; color:#8b3d17; text-transform:uppercase; }
.rating-vue img { vertical-align:middle; }
.rating-vue .rating-top-pagination > tbody { display:block; }
.rating-vue .rating-top-pagination > tbody > tr { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:4px 12px; }
.rating-vue .rating-top-pagination > tbody > tr > td { width:auto; }
.rating-vue .pagination-controls { min-inline-size:0; }
.rating-vue .rating-search { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:6px; margin:0; }
.rating-vue .rating-search label { font-weight:bold; }
.rating-vue .rating-search #rating-nick {
    width:128px;
    max-width:100%;
    border:1px solid #c49485;
    border-radius:0;
    background:#ffe7c5;
}
.rating-vue .rating-table-wrap { overflow:auto; margin-block:6px; }
.rating-vue .user-rating { width:60%; min-width:290px; margin:auto; border-collapse:collapse; }
.rating-vue .user-rating td, .rating-vue .user-rating th { padding:4px; color:#631c0b; border:1px solid #db9f73; }
.rating-vue .user-rating th { color:#955c4a; }
.rating-vue .rating-number { text-align:center; }
.rating-vue .rating-plain-button { border:0; background:none; padding:0 2px; cursor:pointer; font:inherit; }
.rating-vue .rating-name { color:#ba0000; font-weight:bold; }
.rating-vue .bg_l3 { background-image:url('/img/bg/bg_l3.gif'); }
.rating-vue .auction-page-list a { display:grid; place-items:center; min-width:17px; height:17px; font-size:9px; text-decoration:none; }
.rating-vue .pg-act { background:url('/img/bg/pg-act.gif') no-repeat center; }
.rating-vue .pg-inact { background:url('/img/bg/pg-inact.gif') no-repeat center; }
.rating-vue .pg-act_lnk { color:#fff3d2; }
.rating-vue .pg-inact_lnk { color:#c50000; }
@media (max-width: 520px) { .rating-vue { grid-template-columns:1fr; } }
</style>
