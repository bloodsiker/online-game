<script setup>
defineProps({ fight: { type: Object, required: true }, timezone: { type: String, default: 'UTC' } });
const emit = defineEmits(['open', 'private']);
const t = (key) => window.gameTranslate(key);
const crossed = (alive) => (alive ? null : { textDecoration: 'line-through' });
const formatStartedAt = (value, timezone) => {
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    let parts;
    try {
        parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: timezone, day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
        }).formatToParts(date);
    } catch {
        parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'UTC', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
        }).formatToParts(date);
    }
    const part = type => parts.find(item => item.type === type)?.value ?? '00';
    return `${part('day')}.${part('month')} ${part('hour')}:${part('minute')}`;
};
</script>

<template>
    <table class="brd coll p6h p2v dbgl w100">
        <tbody>
        <tr class="nobrd small">
            <td class="dim" width="1%" nowrap>{{ formatStartedAt(fight.startedAt, timezone) }}</td>
            <td class="redd b">
                <a :href="fight.logUrl" @click.prevent="emit('open', fight.logUrl, 990)">{{ fight.title }}</a>
<template v-if="fight.locationName">{{ ' ' }}<small class="dim">&mdash; {{ fight.locationName }} [{{ fight.locationId }}]</small></template>
            </td>
            <td align="right">{{ t('раундов:') }} <b class="redd">{{ fight.rounds }}</b></td>
        </tr>
        <tr>
            <td colspan="3" style="padding-top: 6px; padding-bottom: 6px;">
                <table class="nobrd w100 vatop">
                    <colgroup><col width="50%"><col width="50%"></colgroup>
                    <tbody>
                    <tr>
                        <td>
                            <template v-for="player in fight.players" :key="player.userId">
                                <a href="#" :title="t('Приватное сообщение')" @click.prevent="emit('private', player.name)"><img
                                    src="/main/images/users-arrow.gif" width="12" height="10" align="absmiddle" alt=""></a>&nbsp;<a><b class="grnn"
                                    :style="crossed(player.alive)">{{ player.name }}&nbsp;[{{ player.level }}]</b></a>&nbsp;<a :href="player.infoUrl"
                                    :title="t('Информация о персонаже')" @click.prevent="emit('open', player.infoUrl, 930)"><img
                                    src="/main/images/player_info.gif" width="10" height="10" align="absmiddle" alt=""></a><br>
                            </template>
                        </td>
                        <td>
                            <template v-for="monster in fight.monsters" :key="monster.locationMonsterId">
                                <a><b class="blue" :style="crossed(monster.alive)">{{ monster.name }}&nbsp;[{{ monster.level }}]</b></a>&nbsp;<a
                                    :href="monster.infoUrl" :title="t('Информация о существе')" @click.prevent="emit('open', monster.infoUrl, 915)"><img
                                    src="/main/images/player_info.gif" width="10" height="10" align="absmiddle" alt=""></a><br>
                            </template>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </td>
        </tr>
        <tr class="nobrd small">
            <td colspan="3">
                {{ t('Тип:') }} <b class="redd">{{ fight.typeLabel }}</b>&nbsp;&nbsp;&nbsp;
                {{ t('Длительность: ') }}<b class="redd">{{ fight.duration }}</b>&nbsp;&nbsp;&nbsp;
                <b v-if="fight.winnerLabel">{{ fight.winnerLabel }}</b>
            </td>
        </tr>
        </tbody>
    </table>
</template>
