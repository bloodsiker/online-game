<script setup>
import { onBeforeUnmount, onMounted } from 'vue';
import { visiblePoll } from '../shared/timers.js';
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';
import { sendPrivate } from './actions.js';
const props = defineProps({ initialPage: Object });
const { page, busy, stale, refresh } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.friends),
    fallback: t('Не удалось обновить список.'),
});
function openContacts() {
    window.top.toggleMap?.(false);
    if (window.top.toLocation) window.top.toLocation(page.value.contactsUrl, true);
    else window.location.href = page.value.contactsUrl;
}
function update() { if (!document.hidden && !busy.value && !stale.value) refresh(); }
let timer;
onMounted(() => {
    window.refreshFriends = refresh;
    timer = visiblePoll(update, 15000);
    window.addEventListener('focus', update);
});
onBeforeUnmount(() => {
    timer?.();
    window.removeEventListener('focus', update);
    delete window.refreshFriends;
});
</script>
<template>
<table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0">
    <tbody>
    <tr class="lgb" width="100%" height="100%" style="vertical-align: top">
        <td width="1%" class="lgb-left" style="background-position-y: -5px;"><img src="/img/icon/d.gif" width="15" height="1"><br></td>
        <td valign="top" style="padding: 4px 4px 22px;">
            <template v-for="rel in page.friends" :key="rel.relationshipId">
                <div class="info">
                    <span :class="rel.isOnline ? '' : 'user_offline'">
                        <span class="time">{{ rel.lastOnlineTime ?? '—' }}</span>
                        <img src="/img/icon/users-arrow.gif" class="prv-btn" title="Написать в приват" @click="sendPrivate(rel.userName)" alt="Приват">
                        <a :href="rel.infoUrl" target="_blank" class="pnick" :class="rel.isOnline ? '' : 'user_offline'" title="Информация о персонаже"><b>{{ rel.userName }} [{{ rel.level }}]</b></a>
                        <template v-if="rel.clanName">
                            <template v-if="rel.clanIconUrl">
                                <img class="clan-icon" :src="rel.clanIconUrl" :title="rel.clanName" :alt="rel.clanName" :style="rel.isOnline ? '' : 'opacity:.6'">
                            </template><template v-else>
                                <span class="clan-tag">[{{ rel.clanName }}]</span>
                            </template>
                        </template>
                    </span>
                </div>
            </template><template v-if="!page.friends.length">
                <br><br>
                <div align="center"><b class="redd">{{ t('У Вас нет друзей.') }}</b></div>
            </template>

            <br>
            <div align="center">
                    <a href="#" class="cht-btn-parent cht-btn-left" @click.prevent="openContacts"><span class="cht-btn-right"><span class="cht-btn">{{ t('Контакты') }}</span></span></a>
            </div>
        </td>
        <td width="1%" class="lgb-right" style="background-position-y: -5px;"><img src="/img/icon/d.gif" width="15" height="1"><br></td>
    </tr>
    <tr style="position: absolute; bottom: 0; left: -3px">
        <td class="tbl-main_separator-v" width="3"><img src="/img/bg/separator_v.gif" width="3" height="1"></td>
        <td width="100%" height="18" style="background: url(/img/bg/tbl-main_users-bottom.gif) repeat-x; padding-left: 14px; color: rgb(66, 42, 23);"><b>Друзей:</b> <b style="color:#FF0000;">{{ page.friends.length }}</b></td>
    </tr>
    </tbody>
</table>
</template>
