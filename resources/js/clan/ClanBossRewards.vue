<script setup>
import { t } from '../shop/display.js';
import { openInfo } from './actions.js';
import ClanPlayer from './ClanPlayer.vue';

defineProps({ groups: { type: Array, required: true }, archived: Boolean });
</script>

<template>
    <section class="clan-rewards">
        <span class="section-title">{{ t('Выданные награды') }}</span>
        <template v-for="group in groups" :key="group.id">
            <p class="b">{{ t('Этап') }} {{ group.stage ?? '—' }} — {{ t('Босс') }}: {{ group.boss }}</p>
            <table class="history-tbl" cellspacing="0" cellpadding="0">
                <thead><tr><th>{{ t('Получатель') }}</th><th>{{ t('Полученные награды') }}</th><th>{{ t('Основание') }}</th><th>{{ t('Выдано') }}</th></tr></thead>
                <tbody>
                    <tr v-for="(row, index) in group.rows" :key="row.id" :class="row.self ? 'me-row' : (index % 2 ? 'bg_l' : '')">
                        <td><ClanPlayer v-if="row.player" :player="{ ...row.player, name: row.label }" link-name /><b v-else>{{ row.label }}</b></td>
                        <td>
                            <div v-for="(reward, rewardIndex) in row.rewards" :key="rewardIndex">
                                <template v-if="reward.url">
                                    <a :href="reward.url" :style="{ color: reward.color }" target="_blank" rel="noopener" @click="openInfo($event, 730, 700)">{{ reward.label }}</a>
                                    ×{{ reward.count }} <small v-if="reward.warehouse">({{ t('Клановое хранилище') }})</small>
                                </template>
                                <template v-else>{{ reward.label }}</template>
                            </div>
                            <template v-if="!row.rewards.length">{{ t('Награды не начислялись.') }}</template>
                        </td>
                        <td>{{ row.reason }}</td><td nowrap>{{ row.date }}</td>
                    </tr>
                </tbody>
            </table>
        </template>
        <div v-if="!groups.length" class="empty-state">{{ t(archived ? 'Подробный учёт наград для этого похода не вёлся.' : 'Награды появятся после убийства босса или завершения похода.') }}</div>
    </section>
</template>
