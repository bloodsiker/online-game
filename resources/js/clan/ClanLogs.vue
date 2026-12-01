<script setup>
import { t } from '../shop/display.js';
import ClanPanel from './ClanPanel.vue';
import ClanButton from './ClanButton.vue';
import ClanPagination from './ClanPagination.vue';

const props = defineProps({ page: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['navigate']);

function filter(event) {
    const url = new URL(props.page.url);
    for (const [name, value] of new FormData(event.currentTarget)) {
        if (value) url.searchParams.set(name, value);
    }
    emit('navigate', url.href);
}
</script>

<template>
    <ClanPanel :title="t('Логи клана')" padding="6px 0">
        <form :action="page.url" method="get" class="clan-inline-form" @submit.prevent="filter">
            <label for="clan-log-type">{{ t('Тип события:') }}</label>
            <select id="clan-log-type" name="action" class="dbgl brd" :value="page.filterAction || ''">
                <option value="">— {{ t('все') }} —</option>
                <option v-for="action in page.actions" :key="action.key" :value="action.key">{{ action.label }}</option>
            </select>
            <label for="clan-log-player">{{ t('Игрок:') }}</label>
            <input id="clan-log-player" name="player" type="text" class="dbgl brd" :value="page.filterUser">
            <ClanButton small type="submit" :label="t('Применить')" :width="80" :disabled="busy" />
            <ClanButton v-if="page.filterAction || page.filterUser" small :label="t('Сбросить')" :width="80" :disabled="busy"
                        @click="emit('navigate', page.url)" />
        </form>
        <ClanPagination :pagination="page.pagination" />
        <table class="log-table coll" cellspacing="0" cellpadding="0">
            <thead><tr>
                <th width="120">{{ t('Дата') }}</th><th width="140">{{ t('Тип события') }}</th><th width="110">{{ t('Игрок') }}</th><th>{{ t('Описание') }}</th>
            </tr></thead>
            <tbody>
                <tr v-for="(entry, index) in page.rows" :key="entry.id" :class="{ bg_l: index % 2 }">
                    <td nowrap>{{ entry.date }}</td><td nowrap><b>{{ entry.action }}</b></td><td nowrap>{{ entry.user }}</td><td>{{ entry.detail }}</td>
                </tr>
                <tr v-if="!page.rows.length"><td colspan="4" class="clan-empty">{{ t('Записей не найдено') }}</td></tr>
            </tbody>
        </table>
        <ClanPagination :pagination="page.pagination" />
    </ClanPanel>
</template>
