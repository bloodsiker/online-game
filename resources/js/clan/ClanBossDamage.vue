<script setup>
import { t } from '../shop/display.js';
import ClanPlayer from './ClanPlayer.vue';

defineProps({ rows: { type: Array, required: true }, archived: Boolean });
</script>

<template>
    <span class="section-title">{{ t(archived ? 'Вклад участников' : 'Урон по боссу за данж') }}</span>
    <table class="history-tbl" cellspacing="0" cellpadding="0">
        <thead><tr><th>#</th><th>{{ t('Ник игрока') }}</th><th>{{ t(archived ? 'Урон' : 'Урон за данж') }}</th>
            <th>{{ t('Ударов') }}</th><th v-if="archived">{{ t('Награда за этапы') }}</th></tr></thead>
        <tbody>
            <tr v-for="(row, index) in rows" :key="row.player?.id ?? 'deleted-' + index" :class="row.self ? 'me-row' : (index % 2 ? 'bg_l' : '')">
                <td class="rank-cell" :class="'rank-' + (index + 1)">{{ index + 1 }}</td>
                <td class="player-cell">
                    <ClanPlayer v-if="row.player" :player="row.player" link-name><b v-if="row.self" class="grnn me-badge">{{ t('(вы)') }}</b></ClanPlayer>
                    <template v-else>{{ archived ? t('Игрок удалён') : '—' }}</template>
                </td>
                <td align="center"><b class="redd">{{ row.damage }}</b></td>
                <td align="center">{{ row.hits }}</td>
                <td v-if="archived" align="center"><b :class="row.rewarded ? 'grnn' : 'redd'">{{ t(row.rewarded ? 'Получена' : 'Не получена') }}</b></td>
            </tr>
            <tr v-if="!rows.length" class="bg_l"><td :colspan="archived ? 5 : 4" align="center">{{ t(archived ? 'Участники не наносили урон.' : 'Пока никто не бил босса.') }}</td></tr>
        </tbody>
    </table>
</template>
