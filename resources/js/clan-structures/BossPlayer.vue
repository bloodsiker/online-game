<script setup>
import { openWindow,insertName } from './display.js';
defineProps({ player:Object,receipt:Boolean,name:String });
</script>
<template><span v-if="player" class="player-row" :style="receipt ? 'display:inline-flex;align-items:center;gap:4px;white-space:nowrap' : undefined">
<a href="#" class="icon-link" title="Приватное сообщение" @click.prevent="insertName(player.name)"><img src="/img/icon/users-arrow.gif" width="12" height="10" border="0" :alt="receipt ? 'Приватное сообщение' : undefined"></a>
<a v-if="player.clan" :href="player.clan.url" class="icon-link" :title="player.clan.name" @click.prevent="openWindow(player.clan.url,730,700)"><img :src="player.clan.icon" :alt="player.clan.name" width="13" height="13" border="0" style="vertical-align:middle"></a>
<a :href="player.url" :class="receipt ? undefined : 'player-name'" @click.prevent="openWindow(player.url,receipt ? 730 : 930,receipt ? 800 : 700)"><b :class="receipt ? undefined : 'kser0'">{{ name || player.name }}&nbsp;[{{ player.level }}]</b></a>
<a :href="player.url" class="icon-link" title="Информация о персонаже" @click.prevent="openWindow(player.url,receipt ? 730 : 930,receipt ? 800 : 700)"><img src="/main/images/player_info.gif" width="10" height="10" border="0" :alt="receipt ? 'Информация о персонаже' : undefined"></a>
<b v-if="!receipt && player.me" class="grnn me-badge">(вы)</b>
</span><template v-else>—</template></template>
