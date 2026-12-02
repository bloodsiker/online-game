<script setup>
import BossPlayer from './BossPlayer.vue';
import { openWindow } from './display.js';
import { t } from '../shop/display.js';
defineProps({ groups:Array });
</script>
<template><div style="margin-top:12px">
<span class="section-title">{{ t('Выданные награды') }}</span>
<template v-for="(group,index) in groups" :key="index">
<p class="b" style="margin:8px 0 4px">{{ t('Этап') }} {{ group.number }} — {{ t('Босс') }}: {{ group.bossName }}</p>
<table class="history-tbl" cellspacing="0" cellpadding="0"><thead><tr><th>{{ t('Получатель') }}</th><th>{{ t('Полученные награды') }}</th><th>{{ t('Основание') }}</th><th>{{ t('Выдано') }}</th></tr></thead>
<tbody><tr v-for="(receipt,index) in group.rows" :key="receipt.id" :class="receipt.me ? 'me-row' : (index % 2 ? 'bg_l' : '')">
<td><BossPlayer v-if="receipt.type === 'player' && receipt.player" :player="receipt.player" :name="receipt.name" receipt />
<b v-else-if="receipt.type === 'clan'">{{ t('Клан') }} «{{ receipt.name }}»</b><b v-else>{{ receipt.name }}</b></td>
<td><template v-if="receipt.rewards.length"><div v-for="(entry,index) in receipt.rewards" :key="index">
<template v-if="entry.type === 'item'"><a :href="entry.url" :style="{ color:entry.color }" @click.prevent="openWindow(entry.url,730,700)">{{ entry.name }}</a> ×{{ entry.amount }}<small v-if="receipt.type === 'clan'"> ({{ t('Клановое хранилище') }})</small></template><template v-else>{{ entry.label }}</template>
</div></template><template v-else>{{ t('Награды не начислялись.') }}</template></td>
<td>{{ receipt.reason }}</td><td nowrap>{{ receipt.date }}</td>
</tr></tbody></table>
</template><div v-if="!groups.length" class="empty-state">{{ t('Награды появятся после убийства босса или завершения похода.') }}</div>
</div></template>
