<script setup>
import { t } from '../shop/display.js';
import { confirmClanAction } from './actions.js';
import ClanButton from './ClanButton.vue';
import ClanInset from './ClanInset.vue';
import ClanPanel from './ClanPanel.vue';
import ClanProgress from './ClanProgress.vue';

defineProps({ page: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['action']);

function cancel(event, url) {
    const body = new FormData(event.currentTarget);
    confirmClanAction(t('Вы действительно хотите отменить клановый квест?'), () => emit('action', url, body));
}
</script>

<template>
    <ClanPanel :title="t('Клановые квесты')">
        <span class="section-title">{{ t('Активные квесты') }} ({{ page.active.length }})</span>
        <ClanInset v-for="quest in page.active" :key="quest.id" class="quest-frame">
            <div class="active-quest">
                <div class="quest-title">{{ quest.title }}</div>
                <div class="quest-acceptor">
                    {{ t('Выполняет:') }} <b>{{ quest.player }}</b> <span class="clan-secondary">— {{ t('принят') }} {{ quest.started }}</span>
                </div>
                <p v-if="quest.objectives.length" class="clan-objectives-note">{{ t('Прогресс по целям:') }}</p>
                <div v-for="objective in quest.objectives" :key="objective.id" class="progress-row">
                    <span class="progress-label"><b :class="objective.done >= objective.need ? 'grnn' : 'redd'">{{ objective.done >= objective.need ? '✓' : '•' }}</b> {{ objective.label }}</span>
                    <ClanProgress :label="objective.label" :percent="objective.percent" :text="objective.done + ' / ' + objective.need + ' (' + objective.percent + '%)'" />
                </div>
                <p v-if="quest.rewards.length" class="clan-quest-rewards">{{ t('Награда:') }} <b class="q-reward">{{ quest.rewards.join(' | ') }}</b></p>
                <form v-if="quest.cancel" :id="'clan-cancel-' + quest.id" :action="quest.cancel" method="post" class="clan-cancel-quest"
                      @submit.prevent="cancel($event, quest.cancel)">
                    <ClanButton type="submit" :label="t('Отменить квест')" :disabled="busy" />
                </form>
            </div>
        </ClanInset>
        <ClanInset v-if="!page.active.length" class="quest-frame">
            <div class="empty-state">{{ t('Нет активных клановых квестов. Любой член клана может взять квест у NPC.') }}</div>
        </ClanInset>

        <hr class="separator">
        <span class="section-title">{{ t('Доступные квесты') }} ({{ page.available.length }})</span>
        <ClanInset v-for="quest in page.available" :key="quest.id" class="quest-frame">
            <div class="quest-card">
                <div class="q-title">
                    {{ quest.title }}
                    <span v-if="quest.active" class="badge-active">{{ t('в процессе') }}</span>
                    <span v-else-if="quest.cooldown" class="badge-cooldown">{{ t('доступен через') }} {{ quest.cooldown }}</span>
                    <span class="q-period">{{ quest.period }}</span>
                </div>
                <div v-if="quest.description" class="q-desc" v-html="quest.description"></div>
                <div v-for="(objective, index) in quest.objectives" :key="index" class="q-obj">• {{ objective }}</div>
                <p v-if="quest.rewards.length" class="clan-quest-rewards">{{ t('Награда:') }} <b class="q-reward">{{ quest.rewards.join(' | ') }}</b></p>
            </div>
        </ClanInset>
        <ClanInset v-if="!page.available.length" class="quest-frame">
            <div class="empty-state">{{ t('Нет доступных клановых квестов.') }}</div>
        </ClanInset>

        <hr class="separator">
        <span class="section-title">{{ t('История выполнения') }}</span>
        <ClanInset class="quest-frame">
            <table v-if="page.history.length" class="history-tbl" cellspacing="0" cellpadding="0">
                <thead><tr><th>{{ t('Квест') }}</th><th>{{ t('Выполнил') }}</th><th>{{ t('Завершён') }}</th><th>{{ t('Следующий запуск') }}</th></tr></thead>
                <tbody><tr v-for="entry in page.history" :key="entry.id">
                    <td>{{ entry.title }}</td><td>{{ entry.player }}</td><td nowrap>{{ entry.completed }}</td>
                    <td nowrap>
                        <span v-if="entry.cooldown" class="req-wait">{{ t('через') }} {{ entry.cooldown }}</span>
                        <span v-else-if="entry.reset" class="req-ok">{{ t('доступен') }}</span>
                        <template v-else>—</template>
                    </td>
                </tr></tbody>
            </table>
            <div v-else class="empty-state">{{ t('История пуста.') }}</div>
        </ClanInset>
    </ClanPanel>
</template>
