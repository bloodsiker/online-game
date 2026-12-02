<script setup>
import GameFrame from '../shared/GameFrame.vue';
import RepProgress from '../reputation/RepProgress.vue';
import InsetFrame from './InsetFrame.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { money, t } from '../shop/display.js';
import './influence.css';
import './detail.css';

const props = defineProps({ initialPage: { type: Object, required: true } });
const { page, busy, message, follow } = useGamePage(props.initialPage, {
    valid: (data) => ['list', 'detail'].includes(data?.kind),
    fallback: t('Не удалось загрузить влияние.'),
});
const progressHint = (entry) => `${entry.points} ${t('из')} ${entry.next?.required ?? entry.points}`;
const groups = [
    { key: 'bonuses', title: 'Бонусы территории', empty: 'Нет бонусов' },
    { key: 'stats', title: 'Характеристики медали', empty: 'Нет бонусов' },
    { key: 'rewards', title: 'Награды уровня', empty: 'Нет разовой награды' },
];
</script>

<template>
    <GameFrame :aria-busy="busy">
        <p v-if="message" role="status">{{ message }}</p>
        <template v-if="page.kind === 'list'">
            <InsetFrame class="influence-intro"><div class="influence-intro__content">{{ t('Влияние отражает ваши заслуги на территориях и открывает местные награды и возможности.') }}</div></InsetFrame>
            <div v-if="!page.cards.length" class="influence-empty">{{ t('Вы ещё не получали влияние. Участвуйте в событиях на картах, чтобы заработать первые очки.') }}</div>
            <div v-else class="influence-list">
                <article v-for="card in page.cards" :key="card.id" class="influence-card">
                    <div class="influence-card__title"><a v-if="card.detailsUrl" :href="card.detailsUrl" @click="follow($event, card.detailsUrl)">{{ card.name }}</a><template v-else>{{ card.name }}</template></div>
                    <div class="influence-card__body">
                        <div class="influence-medal" :title="card.medalLabel"><img :src="card.medal || '/img/bg/empty_slot.gif'" width="60" height="60" alt=""></div>
                        <div class="influence-level">{{ card.level }}</div>
                        <div class="influence-points">{{ t('Влияние:') }} <b>{{ money(card.points) }}</b></div>
                        <RepProgress :percent="card.percent" :hint="progressHint(card)" />
                        <div class="influence-next">
                            <template v-if="card.next">{{ t('Следующий уровень:') }} <b>{{ card.next.name }}</b><br>{{ t('Нужно влияния:') }} {{ money(card.next.required) }}</template>
                            <template v-else>{{ t('Достигнут максимальный уровень влияния') }}</template>
                        </div>
                        <div v-if="card.detailsUrl" class="influence-actions"><a :href="card.detailsUrl" @click="follow($event, card.detailsUrl)">{{ t('Подробнее об уровнях и бонусах »') }}</a></div>
                    </div>
                </article>
            </div>
        </template>
        <main v-else class="influence-detail">
            <div class="influence-detail__back">← <a :href="page.back" @click="follow($event, page.back)">{{ t('Все территории') }}</a></div>
            <InsetFrame class="influence-summary"><div class="influence-summary__content">
                <h1>{{ t('Влияние в') }} {{ page.map }}</h1>
                <div class="influence-summary__points">{{ t('Ваше влияние:') }} <b>{{ money(page.points) }}</b></div>
                <RepProgress :percent="page.percent" :hint="progressHint(page)" />
                <div class="influence-summary__next">
                    <template v-if="!page.levels.length">{{ t('Шкала уровней для этой территории пока не настроена') }}</template>
                    <template v-else-if="page.next">{{ t('До уровня') }} «{{ page.next.name }}» {{ t('осталось') }} <b>{{ money(Math.max(0, page.next.required - page.points)) }}</b></template>
                    <template v-else>{{ t('Достигнут максимальный уровень влияния') }}</template>
                </div>
            </div></InsetFrame>
            <h2 class="influence-scale-title">{{ t('Шкала уровней влияния') }}</h2>
            <InsetFrame v-for="level in page.levels" :key="level.id" class="influence-level-frame">
                <article class="influence-level-card" :class="level.current ? 'is-current' : level.reached ? 'is-reached' : 'is-locked'">
                    <div class="influence-level-card__medal">
                        <div class="influence-medal-frame" :title="level.medal?.description ?? t('Медаль не предусмотрена')"><img :src="level.medal?.image || '/img/bg/empty_slot.gif'" alt=""></div>
                        <div class="influence-level-card__number">{{ t('Уровень') }} {{ level.number }}</div>
                    </div>
                    <div class="influence-level-card__main">
                        <h2>{{ level.name }}</h2>
                        <div class="influence-level-card__threshold">{{ t('От') }} {{ money(level.required) }} {{ t('влияния') }}</div>
                        <span class="influence-level-card__state">{{ t(level.current ? 'Текущий уровень' : level.reached ? 'Достигнут' : 'Не достигнут') }}</span>
                        <div v-if="level.medal" class="influence-level-card__description"><b>{{ level.medal.name }}</b><template v-if="level.medal.description"><br>{{ level.medal.description }}</template></div>
                    </div>
                    <div class="influence-benefits">
                        <section v-for="group in groups" :key="group.key" class="influence-benefit">
                            <h3>{{ t(group.title) }}</h3>
                            <ul v-if="level[group.key].length">
                                <li v-for="(row, index) in level[group.key]" :key="index">
                                    <template v-if="row.url"><a class="influence-reward-item" :href="row.url" target="_blank" rel="noopener">{{ row.label }}</a> × {{ row.value }}</template>
                                    <template v-else>{{ row.label }}: <b>{{ group.key === 'rewards' ? money(row.value) : '+' + row.value }}{{ row.percent ? '%' : '' }}</b></template>
                                </li>
                            </ul>
                            <span v-else class="influence-benefit__empty">{{ t(group.empty) }}</span>
                        </section>
                    </div>
                </article>
            </InsetFrame>
            <div v-if="!page.levels.length" class="influence-empty">{{ t('Для этой территории пока не настроена шкала влияния.') }}</div>
        </main>
    </GameFrame>
</template>
