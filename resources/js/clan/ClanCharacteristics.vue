<script setup>
import { t } from '../shop/display.js';
import ClanPanel from './ClanPanel.vue';
import ClanProgress from './ClanProgress.vue';

defineProps({ page: { type: Object, required: true }, busy: Boolean });
</script>

<template>
    <ClanPanel :title="t('Характеристики клана')">
        <table class="clan-stats" cellspacing="0" cellpadding="0">
            <tbody>
                <tr class="bg_l"><th scope="row">{{ t('Клан') }}</th><td><b>{{ page.name }}</b></td></tr>
                <tr><th scope="row">{{ t('Дата создания клана') }}</th><td>{{ page.created }}</td></tr>
                <tr class="bg_l"><th scope="row">{{ t('Уровень клана') }}</th><td><b class="level-value">{{ page.level }}</b></td></tr>
                <tr><th scope="row">{{ t('Общий опыт клана') }}</th><td><b>{{ page.experience }}</b></td></tr>
                <tr class="bg_l"><th scope="row">{{ t('Налог оплачен до') }}</th><td><span :class="page.taxPaid ? 'tax-paid' : 'tax-overdue'">{{ page.tax }}</span></td></tr>
                <template v-if="page.next">
                    <tr><th scope="row">{{ t('Следующий уровень') }}</th><td>{{ page.next.level }} <span class="muted">({{ page.next.hint }})</span></td></tr>
                    <tr class="bg_l"><th scope="row">{{ t('До следующего уровня') }}</th><td><b>{{ page.next.remaining }}</b></td></tr>
                    <tr><th scope="row">{{ t('Прогресс уровня') }}</th><td>
                        <ClanProgress :label="t('Прогресс уровня')" :percent="page.next.progress" :text="page.next.current + '/' + page.next.required" />
                    </td></tr>
                </template>
                <tr v-else><th scope="row">{{ t('Прогресс уровня') }}</th><td><b class="grnn">{{ t('Достигнут максимальный уровень') }}</b></td></tr>
            </tbody>
        </table>
    </ClanPanel>
</template>
