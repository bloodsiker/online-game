<script setup>
import { t } from '../shop/display.js';
import { openInfo, privateMessage } from './actions.js';

defineProps({ player: { type: Object, required: true }, linkName: Boolean });
</script>

<template>
    <span class="clan-player">
        <button type="button" class="clan-private" :aria-label="t('Приватное сообщение')" :title="t('Приватное сообщение')"
                @click="privateMessage(player.name)"><img src="/img/icon/users-arrow.gif" width="12" height="10" alt=""></button>
        <a v-if="player.clan" :href="player.clan.url" :title="player.clan.name" target="_blank" rel="noopener"
           @click="openInfo($event, 730, 700)"><img :src="player.clan.icon" width="13" height="13" :alt="player.clan.name"></a>
        <a v-if="linkName" :href="player.url" class="player-name" target="_blank" rel="noopener" @click="openInfo($event, 930, 800)">
            <b class="kser0">{{ player.name }}&nbsp;[{{ player.level }}]</b>
        </a>
        <b v-else class="kser0">{{ player.name }}&nbsp;[{{ player.level }}]</b>
        <a :href="player.url" :title="t('Информация о персонаже')" target="_blank" rel="noopener"
           @click="openInfo($event, 930, 800)"><img src="/main/images/player_info.gif" width="10" height="10" :alt="t('Информация о персонаже')"></a>
        <slot />
    </span>
</template>
