<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { everySecond } from '../shared/timers.js';
import { money, t } from '../shop/display.js';
import { openInfo } from './actions.js';
import ClanBossDamage from './ClanBossDamage.vue';
import ClanBossRewards from './ClanBossRewards.vue';
import ClanPagination from './ClanPagination.vue';
import ClanPanel from './ClanPanel.vue';

const props = defineProps({ page: { type: Object, required: true }, busy: Boolean });
const slide = ref(0);
const now = ref(Date.now());
const plurals = new Intl.PluralRules(document.documentElement.lang);
let timer;
const percent = computed(() => {
    const run = props.page.run;
    return run?.maxHp ? Math.min(100, Math.round(run.hp / run.maxHp * 100)) : 0;
});

watch(() => props.page.run, run => {
    slide.value = run?.activeIndex ?? 0;
    timer?.();
    timer = null;
    if (run && (run.expiresAt || run.batchAt)) {
        now.value = Date.now();
        timer = everySecond(() => { now.value = Date.now(); });
    }
}, { immediate: true });

onBeforeUnmount(() => timer?.());

function position(index) {
    return ({ '-1': 'left', 0: 'center', 1: 'right' })[index - slide.value] ?? 'hidden';
}

function remaining(timestamp) {
    return timestamp - Math.floor(now.value / 1000);
}

function words(number, one, few, many) {
    return number + ' ' + t(({ one, few })[plurals.select(number)] ?? many);
}

function runTime(timestamp) {
    if (!timestamp) return t('без ограничения');
    const seconds = remaining(timestamp);
    if (seconds <= 0) return t('истекло');

    const days = Math.floor(seconds / 86400);
    const hours = Math.floor(seconds % 86400 / 3600);
    const minutes = Math.floor(seconds % 3600 / 60);

    return [
        days ? words(days, 'день', 'дня', 'дней') : '',
        days || hours ? words(hours, 'час', 'часа', 'часов') : '',
        words(minutes, 'минута', 'минуты', 'минут'),
    ].filter(Boolean).join(' ');
}

function batchTime(timestamp) {
    if (!timestamp || remaining(timestamp) <= 0) return t('доступен');

    const seconds = remaining(timestamp);
    if (seconds < 60) return t('через') + ' ' + seconds + ' ' + t('сек.');

    const minutes = Math.ceil(seconds / 60);
    const days = Math.floor(minutes / 1440);
    const hours = Math.floor(minutes % 1440 / 60);
    const rest = minutes % 60;
    return t('через') + ' ' + [
        days && days + t('д'), hours && hours + t('ч'), rest && rest + t('м'),
    ].filter(Boolean).join(' ');
}
</script>

<template>
    <ClanPanel id="clan-boss-current" :title="t(page.archived ? 'Результаты похода' : 'Башня Восхождения')" padding="6px 4px">
        <template v-if="page.archived">
            <span class="section-title">{{ page.archived.heading }}</span>
            <div class="info-bar">
                <span class="info-pill"><span class="lbl">{{ t('Данж:') }}</span> <b>{{ page.archived.name }}</b></span>
                <span class="info-pill"><span class="lbl">{{ t('Итог:') }}</span> <b class="archive-status" :class="page.archived.completed ? 'archive-status--completed' : 'archive-status--expired'">{{ page.archived.result }}</b></span>
                <span class="info-pill"><span class="lbl">{{ t('Начат:') }}</span> <b>{{ page.archived.started }}</b></span>
                <span class="info-pill"><span class="lbl">{{ t('Завершён:') }}</span> <b>{{ page.archived.finished }}</b></span>
            </div>
            <span class="section-title">{{ t('Этапы похода') }}</span>
            <table class="history-tbl" cellspacing="0" cellpadding="0">
                <thead><tr><th>{{ t('Этап') }}</th><th>{{ t('Босс') }}</th><th>{{ t('Результат') }}</th>
                    <th>{{ t('Урон клана') }}</th><th>{{ t('Убит') }}</th><th>{{ t('Время на убийство') }}</th></tr></thead>
                <tbody>
                    <tr v-for="(stage, index) in page.archived.stages" :key="stage.id" :class="{ bg_l: index % 2 }">
                        <td align="center">{{ stage.stage ?? '—' }}</td>
                        <td><a v-if="stage.url" :href="stage.url" target="_blank" rel="noopener" @click="openInfo($event, 730, 850)">{{ stage.name }}</a>
                            <template v-else>{{ stage.name }}</template></td>
                        <td><b :class="stage.killed ? 'grnn' : 'redd'">{{ stage.result }}</b></td>
                        <td align="center"><b>{{ stage.damage }}</b></td><td align="center">{{ stage.killedAt }}</td>
                        <td align="center">{{ stage.duration || '—' }}</td>
                    </tr>
                    <tr v-if="!page.archived.stages.length" class="bg_l"><td colspan="6" align="center">{{ t('В походе не было завершённых этапов.') }}</td></tr>
                </tbody>
            </table>
            <ClanBossDamage :rows="page.archived.damage" archived />
            <ClanBossRewards :groups="page.archived.rewards" archived />
        </template>
        <template v-else-if="page.run">
            <div v-if="page.run.slides.length" class="boss-run-layout">
                <div class="boss-carousel">
                    <button type="button" class="boss-run-arrow boss-run-arrow--prev" :aria-label="t('Предыдущий босс')"
                            :disabled="slide === 0" @click="slide--"><img src="/main/images/p-left-red-new.gif" alt=""></button>
                    <div class="boss-carousel__viewport">
                        <div v-for="(boss, index) in page.run.slides" :key="index" class="boss-carousel__slide" :class="'boss-carousel__slide--' + position(index)"
                             :inert="position(index) === 'hidden'">
                            <div class="boss-history__card">
                                <component :is="boss.url ? 'a' : 'div'" class="boss-carousel__link" :href="boss.url"
                                           :target="boss.url ? '_blank' : undefined" :rel="boss.url ? 'noopener' : undefined"
                                           @click="boss.url && openInfo($event, 730, 850)">
                                    <div class="boss-history__portrait"><img :src="boss.image" :alt="boss.name"></div>
                                    <div class="boss-history__name">{{ boss.name }}</div>
                                </component>
                                <div class="boss-history__stage">{{ t('Этап') }} {{ boss.stage ?? '—' }}</div>
                                <div v-if="boss.state === 'active'" class="boss-carousel__state">{{ t('Сейчас в бою') }}</div>
                                <div v-else class="boss-history__defeated">{{ boss.state === 'defeated' ? '✓ ' + t('Повержен') : t('Впереди') }}</div>
                                <div v-if="boss.duration" class="boss-history__stage">{{ t('Время на убийство') }}: {{ boss.duration }}</div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="boss-run-arrow boss-run-arrow--next" :aria-label="t('Следующий босс')"
                            :disabled="slide === page.run.slides.length - 1" @click="slide++"><img src="/main/images/p-right-red-new.gif" alt=""></button>
                </div>
                <div class="boss-card boss-current-info">
                    <div class="boss-card__header">{{ page.run.bossName }} — {{ t('состояние боя') }}</div>
                    <div class="boss-card__body">
                        <div class="boss-card__progress-title">{{ t('Здоровье босса:') }} {{ money(page.run.hp) }} / {{ money(page.run.maxHp) }} HP ({{ percent }}%)</div>
                        <div class="hpbar" role="progressbar" :aria-label="t('Здоровье босса:')" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100"><div :style="{ width: percent + '%' }"></div></div>
                        <div class="boss-card__details">
                            <div class="boss-card__detail"><span class="lbl">{{ t('Данж:') }}</span> <b class="redd">{{ page.run.name }}</b></div>
                            <div class="boss-card__detail"><span class="lbl">{{ t('До конца похода:') }}</span> <b class="redd">{{ runTime(page.run.expiresAt) }}</b></div>
                            <div class="boss-card__detail"><span class="lbl">{{ t('Ударов в пакете осталось:') }}</span> <b class="redd">{{ page.run.hitsLeft ?? '—' }}/{{ page.run.batchSize }}</b></div>
                            <div class="boss-card__detail"><span class="lbl">{{ t('Следующий пакет:') }}</span>
                                <b :class="page.run.batchAt && remaining(page.run.batchAt) > 0 ? 'redd' : 'grnn'">{{ batchTime(page.run.batchAt) }}</b></div>
                        </div>
                    </div>
                </div>
            </div>
            <template v-else>
                <div class="empty-state"><b>{{ t('Босс сейчас недоступен.') }}</b></div>
                <div class="info-bar">
                    <span class="info-pill"><span class="lbl">{{ t('Данж:') }}</span> <b class="redd">{{ page.run.name }}</b></span>
                    <span class="info-pill"><span class="lbl">{{ t('Этап:') }}</span> <b class="redd">{{ page.run.stage ?? '—' }}</b></span>
                    <span class="info-pill"><span class="lbl">{{ t('До конца данжа:') }}</span> <b class="redd">{{ runTime(page.run.expiresAt) }}</b></span>
                </div>
            </template>
            <ClanBossDamage :rows="page.run.damage" />
            <ClanBossRewards :groups="page.run.rewards" />
        </template>
        <div v-else class="empty-state"><b>{{ t('Поход не открыт.') }}</b> {{ t('Лидер клана может открыть поход в логове кланового босса.') }}</div>
    </ClanPanel>

    <ClanPanel id="clan-boss-history" :title="t('История походов')" padding="6px 4px">
        <table class="history-tbl" cellspacing="0" cellpadding="0">
            <thead><tr><th>{{ t('Данж') }}</th><th>{{ t('Начат') }}</th><th>{{ t('Завершён') }}</th><th>{{ t('Итог') }}</th><th>{{ t('Результаты') }}</th></tr></thead>
            <tbody>
                <tr v-for="(entry, index) in page.history" :key="entry.id" :class="{ bg_l: index % 2 }">
                    <td><b>{{ entry.name }}</b></td><td class="archive-meta">{{ entry.started }}</td><td class="archive-meta">{{ entry.finished }}</td>
                    <td align="center"><b class="archive-status" :class="entry.completed ? 'archive-status--completed' : 'archive-status--expired'">{{ entry.status }}</b></td>
                    <td align="center"><a :href="entry.url" class="clan-history-view" data-clan-navigation>{{ t('Посмотреть') }}</a></td>
                </tr>
                <tr v-if="!page.history.length" class="bg_l"><td colspan="5" align="center">{{ t('Завершённых походов пока нет.') }}</td></tr>
            </tbody>
        </table>
        <ClanPagination :pagination="page.pagination" />
    </ClanPanel>
</template>
