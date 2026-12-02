<script setup>
import { computed, reactive, ref } from 'vue';
import FriendEntry from './FriendEntry.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';
const props = defineProps({ initialPage: Object, initialMessage: String, initialError: Boolean });
const active = ref('friends');
const names = reactive({ friends: '', enemies: '', ignores: '' });
const { page, busy, stale, message, failed, notice, mutate } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.friends) && Array.isArray(value?.ignores),
    fallback: t('Не удалось обновить список.'),
    result(data) {
        data.success = data.ok;
        if (data.ok) {
            window.top.document.getElementById('who-frame')?.contentWindow?.refreshFriends?.();
        }
    },
});
notice(props.initialMessage, props.initialError);
const tabs = computed(() => [
    { id: 'friends', label: `${t('Друзья')} (${page.value.friends.length + page.value.outgoing.length})` },
    { id: 'incoming', label: t('Дружат со мной') + (page.value.incoming.length ? ` (${page.value.incoming.length})` : '') },
    { id: 'enemies', label: `${t('Враги')} (${page.value.enemies.length})` },
    { id: 'ignores', label: `${t('Игнор-лист')} (${page.value.ignores.length})` },
]);
function act(url, values = {}) {
    if (!busy.value && !stale.value) return mutate(url, new URLSearchParams(values));
}
function add(group) { return act(page.value.actions[group], { name: names[group] }); }
function remove(rel, text) {
    if (busy.value || stale.value) return;
    if (window.confirm(text)) act(rel.removeUrl, { _method: 'DELETE' });
}
</script>
<template>
<table class="coll" width="100%" height="100%" border="0">
<tbody><tr><td valign="top" width="100%">
<table width="100%" border="0" cellspacing="0" cellpadding="0" height="100%">
<tbody>
<tr height="22">
    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
    <td class="tbl-shp-sml tt" valign="top" align="center">
        <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
            <td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22"></td>
            <td align="center" class="tbl-usi_label-center">{{ t('Социальный список') }}</td>
            <td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22"></td>
        </tr></tbody></table>
    </td>
    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
</tr>
<tr>
    <td class="tbl-shp-sides ls">&nbsp;</td>
    <td class="tbl-usi_bg" valign="top">
        <div v-if="message" :class="failed ? 'msg-err' : 'msg-ok'" role="status">{{ message }}</div>

        <table border="0" cellspacing="0" cellpadding="0" style="margin: 6px 8px 0;"><tbody><tr height="21">
            <template v-for="tab in tabs" :key="tab.id">
                <td width="19"><img class="tab-img-l" :data-tab="tab.id" :src="`/img/bg/btn/btn-left${active === tab.id ? 2 : 1}.gif`" width="19" height="21"></td>
                <td class="tab-img-c" :data-tab="tab.id" align="center" style="background-position:center top;background-repeat:repeat-x;padding:0 2px 6px;white-space:nowrap" :style="{ backgroundImage: `url(/img/bg/btn/btn-cent${active === tab.id ? 2 : 1}.gif)` }">
                    <a href="#" @click.prevent="active = tab.id" class="tab-link" :class="active === tab.id ? 'btn_2' : 'btn_1'" :data-tab="tab.id">{{ tab.label }}</a>
                </td>
                <td width="19"><img class="tab-img-r" :data-tab="tab.id" :src="`/img/bg/btn/btn-right${active === tab.id ? 2 : 1}.gif`" width="19" height="21"></td>
            </template>
            <td></td>
        </tr></tbody></table>

        <div id="tab-friends" class="tab-pane" :class="{ active: active === 'friends' }">
            <div class="add-row">
                <label for="friends-name">{{ t('Добавить в друзья:') }}</label>
                <form method="post" :action="page.actions.friends" @submit.prevent="add('friends')">

                    <span class="b-input"><span class="b-input__inner"><input type="text" name="name" id="friends-name" v-model="names.friends" required :disabled="busy || stale" :placeholder="t('Ник персонажа')" maxlength="32" style="width:140px"></span></span>
                    <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale">{{ t('Отправить запрос') }}</button></b></b>
                </form>
            </div>
            <table class="fr" cellspacing="0" style="margin-top:4px">
                <thead><tr><th>{{ t('Персонаж') }}</th><th width="70" align="center">{{ t('Онлайн') }}</th><th width="120" align="center">{{ t('Последний раз') }}</th><th width="100" align="center">{{ t('Статус') }}</th><th width="70" align="center">{{ t('Действия') }}</th></tr></thead>
                <tbody>
                <template v-for="(rel, index) in page.friends" :key="rel.relationshipId">
                    <tr :class="index % 2 ? 'bg_l' : ''">
                        <td><FriendEntry :rel="rel" /></td>
                        <td align="center" class="b"><template v-if="rel.isOnline"><span class="online-dot"></span><span class="grnn">{{ t('Да') }}</span></template><template v-else><span class="offline-dot"></span>{{ t('Нет') }} </template></td>
                        <td align="center" class="last-online b">{{ rel.lastOnlineLabel ?? '—' }}</td>
                        <td align="center" class="grnn"><b>{{ t('друг') }}</b></td>
                        <td align="center"><form method="post" :action="rel.removeUrl" @submit.prevent="remove(rel, t('Удалить из друзей?'))" style="display:inline"> <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale" >{{ t('Удалить') }}</button></b></b></form></td>
                    </tr>
                </template>
                <template v-for="(rel, index) in page.outgoing" :key="rel.relationshipId">
                    <tr :class="(page.friends.length + index) % 2 ? 'bg_l' : ''">
                        <td><FriendEntry :rel="rel" /></td>
                        <td align="center"><template v-if="rel.isOnline"><span class="online-dot"></span><span class="grnn">{{ t('Да') }}</span></template><template v-else><span class="offline-dot"></span>{{ t('Нет') }} </template></td>
                        <td align="center" class="last-online">{{ rel.lastOnlineLabel ?? '—' }}</td>
                        <td align="center" class="pending-status">{{ t('ожидает ответа…') }}</td>
                        <td align="center"><form method="post" :action="rel.removeUrl" @submit.prevent="remove(rel, t('Отменить запрос?'))" style="display:inline"> <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale" >{{ t('Отменить') }}</button></b></b></form></td>
                    </tr>
                </template>
                <template v-if="!page.friends.length && !page.outgoing.length"><tr><td colspan="5" align="center" style="color:#999;padding:8px">{{ t('Список друзей пуст') }}</td></tr></template>
                </tbody>
            </table>
        </div>

        <div id="tab-incoming" class="tab-pane" :class="{ active: active === 'incoming' }">
            <table class="fr" cellspacing="0" style="margin-top:8px">
                <thead><tr><th>{{ t('Персонаж') }}</th><th width="70" align="center">{{ t('Онлайн') }}</th><th width="120" align="center">{{ t('Последний раз') }}</th><th width="180" align="center">{{ t('Действия') }}</th></tr></thead>
                <tbody>
                <template v-for="(rel, index) in page.incoming" :key="rel.relationshipId">
                    <tr :class="index % 2 ? 'bg_l' : ''">
                        <td><FriendEntry :rel="rel" /></td>
                        <td align="center"><template v-if="rel.isOnline"><span class="online-dot"></span><span class="grnn">{{ t('Да') }}</span></template><template v-else><span class="offline-dot"></span>{{ t('Нет') }} </template></td>
                        <td align="center" class="last-online">{{ rel.lastOnlineLabel ?? '—' }}</td>
                        <td align="center">
                            <form method="post" :action="rel.acceptUrl" @submit.prevent="act(rel.acceptUrl, {})" style="display:inline"><b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale">{{ t('Принять') }}</button></b></b></form>
                            &nbsp;
                            <form method="post" :action="rel.declineUrl" @submit.prevent="act(rel.declineUrl, {})" style="display:inline"><b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale">{{ t('Отклонить') }}</button></b></b></form>
                        </td>
                    </tr>
                </template><template v-if="!page.incoming.length">
                    <tr><td colspan="4" align="center" style="color:#999;padding:8px">{{ t('Нет входящих запросов') }}</td></tr>
                </template>
                </tbody>
            </table>
        </div>

        <div id="tab-enemies" class="tab-pane" :class="{ active: active === 'enemies' }">
            <div class="add-row">
                <label for="enemies-name">{{ t('Добавить врага:') }}</label>
                <form method="post" :action="page.actions.enemies" @submit.prevent="add('enemies')">

                    <span class="b-input"><span class="b-input__inner"><input type="text" name="name" id="enemies-name" v-model="names.enemies" required :disabled="busy || stale" :placeholder="t('Ник персонажа')" maxlength="32" style="width:140px"></span></span>
                    <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale">{{ t('Добавить') }}</button></b></b>
                </form>
            </div>
            <table class="fr" cellspacing="0" style="margin-top:4px">
                <thead><tr><th>{{ t('Персонаж') }}</th><th width="70" align="center">{{ t('Онлайн') }}</th><th width="120" align="center">{{ t('Последний раз') }}</th><th width="70" align="center">{{ t('Действия') }}</th></tr></thead>
                <tbody>
                <template v-for="(rel, index) in page.enemies" :key="rel.relationshipId">
                    <tr :class="index % 2 ? 'bg_l' : ''">
                        <td><FriendEntry :rel="rel" /></td>
                        <td align="center"><template v-if="rel.isOnline"><span class="online-dot"></span><span class="grnn">{{ t('Да') }}</span></template><template v-else><span class="offline-dot"></span>{{ t('Нет') }} </template></td>
                        <td align="center" class="last-online">{{ rel.lastOnlineLabel ?? '—' }}</td>
                        <td align="center"><form method="post" :action="rel.removeUrl" @submit.prevent="remove(rel, t('Убрать из врагов?'))" style="display:inline"> <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale" >{{ t('Удалить') }}</button></b></b></form></td>
                    </tr>
                </template><template v-if="!page.enemies.length">
                    <tr><td colspan="4" align="center" style="color:#999;padding:8px">{{ t('Список врагов пуст') }}</td></tr>
                </template>
                </tbody>
            </table>
        </div>

        <div id="tab-ignores" class="tab-pane" :class="{ active: active === 'ignores' }">
            <div class="add-row">
                <label for="ignores-name">{{ t('Добавить в игнор:') }}</label>
                <form method="post" :action="page.actions.ignores" @submit.prevent="add('ignores')">

                    <span class="b-input"><span class="b-input__inner"><input type="text" name="name" id="ignores-name" v-model="names.ignores" required :disabled="busy || stale" :placeholder="t('Ник персонажа')" maxlength="32" style="width:140px"></span></span>
                    <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale">{{ t('Игнорировать') }}</button></b></b>
                </form>
            </div>
            <table class="fr" cellspacing="0" style="margin-top:4px">
                <thead><tr><th>{{ t('Персонаж') }}</th><th width="70" align="center">{{ t('Онлайн') }}</th><th width="120" align="center">{{ t('Последний раз') }}</th><th width="70" align="center">{{ t('Действия') }}</th></tr></thead>
                <tbody>
                <template v-for="(rel, index) in page.ignores" :key="rel.relationshipId">
                    <tr :class="index % 2 ? 'bg_l' : ''">
                        <td><FriendEntry :rel="rel" /></td>
                        <td align="center"><template v-if="rel.isOnline"><span class="online-dot"></span><span class="grnn">{{ t('Да') }}</span></template><template v-else><span class="offline-dot"></span>{{ t('Нет') }} </template></td>
                        <td align="center" class="last-online">{{ rel.lastOnlineLabel ?? '—' }}</td>
                        <td align="center"><form method="post" :action="rel.removeUrl" @submit.prevent="remove(rel, t('Убрать из игнора?'))" style="display:inline"> <b class="butt2 pointer"><b><button type="submit" class="pointer" :disabled="busy || stale" >{{ t('Удалить') }}</button></b></b></form></td>
                    </tr>
                </template><template v-if="!page.ignores.length">
                    <tr><td colspan="4" align="center" style="color:#999;padding:8px">{{ t('Игнор-лист пуст') }}</td></tr>
                </template>
                </tbody>
            </table>
        </div>
    </td>
    <td class="tbl-shp-sides rs">&nbsp;</td>
</tr>
<tr height="10"><td class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb"></td><td class="tbl-shp-sml rb"><b></b></td></tr>
</tbody></table>
</td></tr></tbody></table>

</template>
