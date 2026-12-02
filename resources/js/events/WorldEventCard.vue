<script setup>
import ItemIcon from '../shared/ItemIcon.vue';
import RepProgress from '../reputation/RepProgress.vue';
import { t } from '../shop/display.js';

defineProps({ card: { type: Object, required: true }, now: Number, busy: Boolean, highlighted: Boolean });
defineEmits(['favorite']);

function countdown(seconds) {
    seconds = Math.max(0, seconds);
    return [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
        .map((part) => String(part).padStart(2, '0')).join(':');
}
function untilStart(seconds) {
    const minutes = Math.ceil(Math.max(0, seconds) / 60);
    const days = Math.floor(minutes / 1440);
    const hours = Math.floor(minutes / 60) % 24;
    return [days && `${days}${t('д')}`, (days || hours) && `${hours}${t('ч')}`, `${minutes % 60}${t('м')}`].filter(Boolean).join(' ');
}
</script>

<template>
    <table :id="card.runId ? 'event-run-' + card.runId : undefined" class="world-event-card"
           :class="{ 'world-event-card--highlighted': highlighted }" width="100%" border="0" cellspacing="0" cellpadding="0">
        <tbody>
            <tr height="22"><td width="20" class="tbl-shp-sml lt"></td><td class="tbl-shp-sml tt world-event-card__head"><b>{{ card.title }}</b></td><td width="20" class="tbl-shp-sml rt"></td></tr>
            <tr>
                <td class="tbl-shp-sides ls">&nbsp;</td>
                <td class="tbl-usi_bg">
                    <div class="world-event-card__body">
                        <div class="world-event-card__image user-rewards__item-pic"><img v-if="card.image" class="user-rewards__item-image" :src="card.image" alt=""></div>
                        <div class="world-event-card__content" :class="{ 'world-event-card__content--future': !card.runId }">
                            <div class="world-event-card__content-main">
                                <h3 class="world-event-card__title">
                                    <button type="button" class="world-event-card__favorite" :class="{ 'world-event-card__favorite--active': card.favorite }"
                                            :title="t(card.favorite ? 'Удалить из избранного' : 'Добавить в избранное')"
                                            :aria-label="t('Избранное')" :aria-pressed="card.favorite" :disabled="busy" @click="$emit('favorite', card)"></button>
                                    {{ card.title }}
                                </h3>
                                <p v-if="card.stageId && card.stageCount > 1" class="world-event-card__stage"><b>{{ t('Этап') }} {{ card.stagePosition }}</b></p>
                                <template v-if="card.targets.length">
                                    <p class="world-event-card__targets"><b>{{ t(card.collect ? 'Предметы для сбора' : 'Монстры этапа') }}:</b> {{ card.targets.map(target => target.name).join(', ') }}</p>
                                    <div class="world-event-card__target-list">
                                        <div v-for="(target, index) in card.targets" :key="index" class="world-event-card__target">
                                            <ItemIcon v-if="card.collect" class="user-rewards__item-pic" :id="target.id" :image="target.image" :name="target.name" :href="target.url" :framed="false" />
                                            <a v-else class="user-rewards__item-pic" :href="target.url" target="_blank" rel="noopener"><img class="user-rewards__item-image" :src="target.image" :alt="target.name"></a>
                                        </div>
                                    </div>
                                </template>
                                <!-- The server supplies the same administrator-authored description as the Blade page. -->
                                <div v-html="card.descriptionHtml"></div>
                                <p class="world-event-card__meta"><b>{{ t('Карта:') }}</b> <a v-if="card.mapUrl" :href="card.mapUrl" target="_blank" rel="noopener">{{ card.map }}</a><template v-else>{{ card.map }}</template></p>
                                <p class="world-event-card__locations"><b>{{ t('Локации:') }}</b> {{ card.locations || t('случайные локации по всей карте') }}</p>
                                <div v-if="card.runId" class="world-event-card__influence">
                                    {{ t('Участвуя в этом событии, вы будете увеличивать ваше влияние в') }} {{ card.influenceName }}.<br>
                                    {{ t('Ваш текущий уровень влияния:') }} <b>{{ card.mapInfluence }}</b>.
                                    <small>(+{{ card.influencePerItem }} {{ t(card.collect ? 'за предмет' : 'за монстра') }})</small>
                                </div>
                                <template v-if="card.isActive">
                                    <p><b>{{ t(card.collect ? 'Осталось собрать' : 'Осталось уничтожить') }}:</b> {{ Math.max(0, card.globalLimit - card.collected) }} {{ t('из') }} {{ card.globalLimit }}</p>
                                    <div class="world-event-progress">
                                        <div class="world-event-progress__label"><span>{{ t('Общий прогресс этапа') }}</span><span>{{ card.collected }} / {{ card.globalLimit }}</span></div>
                                        <RepProgress :percent="card.globalPercent" :label="t('Общий прогресс этапа')" />
                                    </div>
                                    <div class="world-event-progress">
                                        <div class="world-event-progress__label"><span>{{ t('Ваш прогресс этапа') }}</span><span>{{ card.playerProgress }} / {{ card.playerLimit }}</span></div>
                                        <RepProgress :percent="card.playerPercent" :label="t('Ваш прогресс этапа')" />
                                    </div>
                                    <div class="world-event-timer" :title="card.endLabel">
                                        <span class="world-event-timer__label">{{ t('До завершения') }}</span>
                                        <span class="world-event-timer__value">{{ countdown(card.endsAt - now) }}</span>
                                    </div>
                                </template>
                                <p v-else-if="card.runId"><b>{{ t('Завершено:') }}</b> {{ card.finishedAt }}</p>
                            </div>
                            <div v-if="!card.runId" class="world-event-card__future-side">
                                <aside class="world-event-card__future-summary">
                                    <div v-if="card.startsAt" class="world-event-timer world-event-timer--start" :title="card.startLabel">
                                        <span class="world-event-timer__label">{{ t('До начала') }}</span>
                                        <span class="world-event-timer__value">{{ untilStart(card.startsAt - now) }}</span>
                                    </div>
                                    <p v-else class="world-event-card__future-limits"><b>{{ t('Следующий запуск:') }}</b> {{ t('вручную.') }}</p>
                                    <p class="world-event-card__future-limits"><b>{{ t('Общая цель этапа:') }}</b> {{ card.globalLimit }}.<br><b>{{ t('Личный лимит этапа:') }}</b> {{ card.playerLimit }}.</p>
                                </aside>
                                <div class="world-event-card__influence">
                                    {{ t('Участвуя в этом событии, вы будете увеличивать ваше влияние в') }} {{ card.influenceName }}.<br>
                                    {{ t('Ваш текущий уровень влияния:') }} <b>{{ card.mapInfluence }}</b>.
                                    <small>(+{{ card.influencePerItem }} {{ t(card.collect ? 'за предмет' : 'за монстра') }})</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
                <td class="tbl-shp-sides rs">&nbsp;</td>
            </tr>
            <tr height="18"><td class="tbl-shp-sml lb"></td><td class="tbl-shp-sml bb"></td><td class="tbl-shp-sml rb"></td></tr>
        </tbody>
    </table>
</template>

<style scoped>
.user-rewards__item-pic :deep(img) { width:100%; height:100%; object-fit:contain; }
</style>
