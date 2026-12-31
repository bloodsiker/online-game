<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { visiblePoll } from '../shared/timers.js';
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';
const props = defineProps({ initialPage: Object, initialMessage: String });
const name = ref('');
const { page, busy, stale, message, failed, notice, mutate, refresh } = useGamePage(props.initialPage, {
    valid: value => value?.actions && Object.hasOwn(value, 'party'),
    fallback: t('Не удалось обновить группу.'),
    result(data) {
        if (data.message && typeof window.top.openGameMessageModal === 'function') {
            window.top.openGameMessageModal({ title: t('Группа'), message: data.message });
            data.message = '';
        }
        if (data.success) window.top.refreshChatChannels?.();
    },
});
onMounted(() => {
    if (props.initialMessage && typeof window.top.openGameMessageModal === 'function') {
        window.top.openGameMessageModal({ title: t('Группа'), message: props.initialMessage });
        window.top.refreshChatChannels?.();
    } else notice(props.initialMessage);
});
async function act(url, values = {}) {
    if (busy.value || stale.value) return;
    await mutate(url, new URLSearchParams(values));
}
function confirmAction(title, text, url, values) {
    if (busy.value || stale.value) return;
    if (typeof window.top.openGameConfirmModal === 'function') {
        window.top.openGameConfirmModal({ title, message: text, onConfirm: () => act(url, values) });
    } else if (window.confirm(text)) act(url, values);
}
function openInfo(event, member) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(member.infoUrl, '', 'width=730,height=800,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}
function privateMessage(member) {
    window.parent.document.getElementById('bottom-frame')?.contentWindow?.postMessage({ type: 'insertPrivate', name: member.name }, window.location.origin);
}
let timer;
function update() { if (!document.hidden && !busy.value && !stale.value) refresh(); }
onMounted(() => { timer = visiblePoll(update, 15000); window.addEventListener('focus', update); });
onBeforeUnmount(() => { timer?.(); window.removeEventListener('focus', update); });
</script>
<template>
<table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0" :aria-busy="busy"><tbody>
<tr class="lgb" width="100%" height="100%" style="vertical-align:top">
<td width="14" class="lgb-left" style="background-position-y:-5px"><img src="/img/icon/d.gif" width="14" height="1"><br></td>
<td valign="top" style="padding:6px 4px 22px">
<div v-if="message" :class="failed ? 'msg-error' : 'msg-success'" role="status">{{ message }}</div>
<template v-if="!page.party">
<form method="post" :action="page.actions.create" @submit.prevent="act(page.actions.create, { max_size: page.maxSize })">
<div align="center" style="width:100%"><span class="butt1 pointer"><span><input :value="t('Создать группу на :count воинов').replace(':count', page.maxSize)" type="submit" class="grnn" :disabled="busy || stale"></span></span></div>
</form>
<div class="rules">{{ t('Принимать новых членов в группу может только лидер.') }}<br>{{ t('Расформировать группу может только лидер группы.') }}<br>{{ t('Для решения спорных вопросов, таких как распределение вещей, напишите в канал группы команду') }} <b>/rand</b></div>
</template>
<template v-else>
<div v-for="member in page.party.members" :key="member.id" class="member-row">
<a href="#" @click.prevent="privateMessage(member)" :title="t('Написать в приват')"><img src="/main/images/users-arrow.gif" border="0" width="12" height="10" align="absmiddle"></a>{{ ' ' }}<img v-if="member.clanIcon" class="clan-icon" :src="member.clanIcon" :title="member.clanName" :alt="member.clanName"><span v-else-if="member.clanName" class="clan-tag">[{{ member.clanName }}]</span>&nbsp;<a class="pnick" :href="member.infoUrl" @click="openInfo($event, member)" :title="t('Информация о персонаже')"><b>{{ member.name }}&nbsp;[{{ member.level }}]</b></a>&nbsp;<a :href="member.infoUrl" @click="openInfo($event, member)" :title="t('Информация о персонаже')"><img src="/main/images/player_info.gif" border="0" width="10" height="10" align="absmiddle"></a><template v-if="member.isLeader">&nbsp;<img src="/main/images/party_leader.gif" :alt="t('Лидер группы')" :title="t('Лидер группы')" width="13" height="13" align="absbottom"></template>
<template v-if="page.party.isLeader && !member.isLeader">&nbsp;<form method="post" :action="page.party.kickUrl" style="display:inline" @submit.prevent="confirmAction(t('Выгнать из группы'), `${t('Выгнать из группы')} ${member.name}?`, page.party.kickUrl, { user_id: member.id })"><a href="#" class="kick-link" :title="t('Выгнать из группы')" @click.prevent="confirmAction(t('Выгнать из группы'), `${t('Выгнать из группы')} ${member.name}?`, page.party.kickUrl, { user_id: member.id })">[{{ t('выгнать') }}]</a></form></template>
</div><br>
<form v-if="page.party.isLeader && page.party.members.length < page.party.maxSize" method="post" :action="page.actions.invite" @submit.prevent="act(page.actions.invite, { party_id: page.party.id, name })">
<table class="coll p0 w100" height="18" cellspacing="0" cellpadding="0" border="0"><tbody><tr valign="top"><td width="47"><img src="/main/images/tbl-aft_label-c-left.gif" width="47" height="18" align="absbottom"></td><td class="curly_label_c b redd" align="center">{{ t('пригласить в группу') }}</td><td width="47"><img src="/main/images/tbl-aft_label-c-right.gif" width="47" height="18" align="absbottom"></td></tr></tbody></table>
<center><table cellspacing="0" cellpadding="0" border="0" style="margin-top:3px"><tbody><tr><td></td><td rowspan="3" align="right" width="73"><input type="image" src="/main/images/btn_ok_off.gif" width="70" height="23" :alt="t('пригласить в группу')" :disabled="busy || stale" @mouseover="$event.target.src = '/main/images/btn_ok_on.gif'" @mouseout="$event.target.src = '/main/images/btn_ok_off.gif'"></td></tr><tr><td class="brdtb" height="24"><input v-model="name" type="text" name="name" class="party_sel" maxlength="50" required :aria-label="t('Ник игрока')" :disabled="busy || stale"></td></tr><tr><td></td></tr></tbody></table></center>
</form>
<div align="center" style="margin-top:10px">
<form v-if="page.party.isLeader" method="post" :action="page.party.disbandUrl" @submit.prevent="act(page.party.disbandUrl, { _method: 'DELETE' })"><input type="image" src="/main/images/btn_disband_off.gif" width="204" height="23" :alt="t('Расформировать группу')" :disabled="busy || stale" @mouseover="$event.target.src = '/main/images/btn_disband_on.gif'" @mouseout="$event.target.src = '/main/images/btn_disband_off.gif'"></form>
<form v-else method="post" :action="page.party.leaveUrl" @submit.prevent="confirmAction(t('Покинуть группу'), t('Вы действительно хотите покинуть группу?'), page.party.leaveUrl)"><span class="butt1 pointer"><span><input :value="t('Покинуть группу')" type="submit" class="grnn" :disabled="busy || stale"></span></span></form>
</div>
</template>
</td><td width="15" class="lgb-right" style="background-position-y:-5px"><img src="/img/icon/d.gif" width="15" height="1"><br></td>
</tr>
<tr v-if="page.party" style="position:absolute;bottom:0;left:-3px"><td class="tbl-main_separator-v" width="3"><img src="/img/bg/separator_v.gif" width="3" height="1"></td><td width="100%" height="18" style="background:url(/img/bg/tbl-main_users-bottom.gif) repeat-x;padding-left:14px;color:rgb(66,42,23)"><b>{{ t('Группа:') }}</b> <b style="color:#FF0000">{{ page.party.members.length }}/{{ page.party.maxSize }}</b></td></tr>
</tbody></table>
</template>
