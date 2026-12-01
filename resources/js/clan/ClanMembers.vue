<script setup>
import { reactive, watch } from 'vue';
import { t } from '../shop/display.js';
import { confirmClanAction, formPayload } from './actions.js';
import ClanButton from './ClanButton.vue';
import ClanPanel from './ClanPanel.vue';
import ClanPlayer from './ClanPlayer.vue';

const props = defineProps({ page: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['action']);
const columns = ['Ник игрока', 'Звание в клане', 'Местоположение', 'Состояние', 'Последний вход', 'Статус', 'Вклад опыта', 'Бонусы', 'Действия'];
const ranks = reactive({});

watch(() => props.page.members, members => {
    for (const player of members) ranks[player.id] = player.role.id;
}, { immediate: true });

function submitRanks(event) {
    const body = new FormData(event.currentTarget);
    const transfer = props.page.leaderRoleId && props.page.members.some(player =>
        player.role.id !== props.page.leaderRoleId
        && Number(body.get(`form[mem][${player.id}][grade]`)) === props.page.leaderRoleId,
    );
    const save = () => emit('action', props.page.saveRoles, body);

    if (transfer) confirmClanAction(t('Вы уверены, что хотите передать руководство кланом?') + ' '
        + t('После подтверждения вы потеряете права главы клана.'), save, t('Передать руководство'));
    else save();
}

function confirm(url, text, method) {
    confirmClanAction(t(text), () => emit('action', url, undefined, method));
}
</script>

<template>
    <ClanPanel id="clan-member-roster" :title="t('Состав клана')" padding="4px 0">
        <table class="coll w100 p10h p2v brd2-all"><tbody><tr class="bg_l"><td>
            <b>{{ t('Игроков в клане:') }}&nbsp; {{ t('всего:') }} <b class="redd">{{ page.members.length }}</b>
                {{ t('из') }} <b class="redd">40</b> / {{ t('online:') }} <b class="redd">{{ page.onlineCount }}</b>
                / {{ t('опыт клана:') }} <b class="redd">{{ page.experience }}</b></b>
        </td></tr></tbody></table>
        <form :action="page.saveRoles" method="post" @submit.prevent="page.saveRoles && submitRanks($event)">
            <table class="coll w100 p10h p4v brd2 clan-roster"><tbody>
                <tr><th v-for="column in columns" :key="column" scope="col">{{ t(column) }}</th></tr>
                <tr v-for="(player, index) in page.members" :key="player.id" :class="{ bg_l: index % 2 }">
                    <td><ClanPlayer :player="player" /></td>
                    <td nowrap>
                        <select v-if="page.saveRoles" v-model="ranks[player.id]" :name="'form[mem][' + player.id + '][grade]'"
                                class="dbgl2 b small" :aria-label="t('Звание в клане') + ' ' + player.name" :disabled="busy">
                            <option v-for="role in page.roles" :key="role.id" :value="role.id">{{ role.name }}</option>
                        </select>
                        <b v-else>{{ player.role.name }}</b>
                    </td>
                    <td align="center"><b><a v-if="player.mapUrl" :href="player.mapUrl" target="_blank" rel="noopener">{{ player.location }}</a><template v-else>{{ player.location }}</template></b></td>
                    <td align="center"><b>{{ t('принят в клан') }}</b></td>
                    <td align="center"><b>{{ player.lastSeen }}</b></td>
                    <td align="center"><b :class="{ grnn: player.online }">{{ t(player.online ? 'online' : 'offline') }}</b></td>
                    <td align="center"><b class="grnn">{{ player.experience }}</b></td>
                    <td align="center"><b class="grnn">{{ player.points }}</b></td>
                    <td align="right" nowrap>
                        <ClanButton v-if="player.leave" small :width="60" :disabled="busy" :label="t('Выйти')"
                                    @click="confirm(player.leave, 'Вы действительно хотите покинуть клан?')" />
                        <ClanButton v-else-if="player.kick" small :width="75" :disabled="busy" :label="t('Исключить')"
                                    @click="confirm(player.kick, 'Вы действительно хотите исключить игрока?', 'DELETE')" />
                    </td>
                </tr>
            </tbody></table>
            <div v-if="page.saveRoles" align="center">
                <ClanButton type="submit" :disabled="busy" :label="t('Сохранить изменения')" :width="160" />
            </div>
        </form>
        <form v-if="page.invite" :action="page.invite" method="post" class="clan-inline-form"
              @submit.prevent="emit('action', page.invite, formPayload($event))">
            <label for="clan-invite">{{ t('Ник игрока') }}</label>
            <input id="clan-invite" name="invite_nick" type="text" required class="dbgl2 brd b small">
            <ClanButton small type="submit" :width="130" :disabled="busy" :label="t('Пригласить в клан')" />
        </form>
    </ClanPanel>

    <ClanPanel v-if="page.requests.length" id="clan-member-requests" :title="page.requestTitle + ' (' + page.requests.length + ')'" padding="4px 0">
        <table class="coll w100 p10h p4v brd2 clan-roster" cellspacing="0" cellpadding="0">
            <thead><tr><th scope="col">{{ t('Ник игрока') }}</th><th scope="col">{{ t('Местоположение') }}</th>
                <th scope="col">{{ t('Статус') }}</th><th scope="col" class="clan-requests-actions">{{ t('Действия') }}</th></tr></thead>
            <tbody>
                <tr v-for="(player, index) in page.requests" :key="player.requestId" :class="{ bg_l: index % 2 }">
                    <td><ClanPlayer :player="player" /></td>
                    <td align="center"><b><a v-if="player.mapUrl" :href="player.mapUrl" target="_blank" rel="noopener">{{ player.location }}</a><template v-else>{{ player.location }}</template></b></td>
                    <td align="center"><b>{{ player.status }}</b></td>
                    <td align="center" class="clan-requests-actions">
                        <template v-if="player.accept">
                            <ClanButton :label="page.acceptLabel" :disabled="busy" @click="emit('action', player.accept)" />
                            <ClanButton :label="page.declineLabel" :disabled="busy" @click="emit('action', player.decline)" />
                        </template>
                        <ClanButton v-else-if="player.cancel" small :label="t('Удалить')" :disabled="busy" :width="100"
                                    @click="confirm(player.cancel, 'Вы действительно хотите отменить запрос на вступление?')" />
                        <template v-else>—</template>
                    </td>
                </tr>
            </tbody>
        </table>
    </ClanPanel>
</template>
