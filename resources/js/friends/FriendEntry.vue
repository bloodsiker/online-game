<script setup>
import { t } from '../shop/display.js';
import { sendPrivate, openInfo } from './actions.js';
defineProps({ rel: Object });
</script>
<template><span :class="rel.isOnline ? '' : 'user_offline'">
    <img src="/img/icon/users-arrow.gif" class="prv-btn" :title="t('Написать в приват')" @click="sendPrivate(rel.userName)" alt="">
    <template v-if="rel.clanName">&nbsp;
        <a v-if="rel.clanIconUrl" :href="rel.clanUrl" target="_blank" :title="rel.clanName"><img class="clan-icon" :src="rel.clanIconUrl" :title="rel.clanName" :alt="rel.clanName" :style="rel.isOnline ? '' : 'opacity:.6'"></a>
        <a v-else class="clan-tag" :href="rel.clanUrl" target="_blank" :title="rel.clanName">[{{ rel.clanName }}]</a>
    </template>
    &nbsp;<a :href="rel.infoUrl" target="_blank" class="pnick" :class="rel.isOnline ? '' : 'user_offline'" :title="t('Информация о персонаже')"><b>{{ rel.userName }} [{{ rel.level }}]</b></a>
    &nbsp;<a :href="rel.infoUrl" :title="t('Информация о персонаже')" @click="openInfo"><img src="/main/images/player_info.gif" width="10" height="10" align="absmiddle" :alt="t('Информация о персонаже')"></a>
</span></template>
