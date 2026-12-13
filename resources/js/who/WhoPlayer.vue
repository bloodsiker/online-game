<script setup>
import { computed } from 'vue';
import { formatWhoTime } from './time.js';

const props = defineProps({
    user: { type: Object, required: true },
    icons: { type: Object, required: true },
    urls: { type: Object, required: true },
    now: { type: Number, required: true },
    global: Boolean,
    timezone: { type: String, default: 'UTC' },
});
defineEmits(['private']);
const t = window.gameTranslate;
const displayTime = computed(() => formatWhoTime(props.user.lastOnlineAt, props.timezone, props.user.time));

const muteTitle = computed(() => {
    const remaining = Date.parse(props.user.chatMuteExpiresAt) - props.now;
    if (!(remaining > 0)) return '';

    const minutes = Math.ceil(remaining / 60000);
    const days = Math.floor(minutes / 1440);
    const hours = Math.floor((minutes % 1440) / 60);
    const rest = minutes % 60;
    const duration = [
        days && days + ' ' + t('д.'),
        hours && hours + ' ' + t('ч.'),
        !days && rest && rest + ' ' + t('мин.'),
    ].filter(Boolean).join(' ');

    return t('Проклятие молчания. Осталось:') + ' ' + duration;
});
// АФК: «АФК 12 мин.: Ушёл ужинать» — в подсказке значка рядом с инфо.
const afkTitle = computed(() => {
    const since = Date.parse(props.user.afkSince);
    if (!Number.isFinite(since)) return '';

    const minutes = Math.max(1, Math.floor((props.now - since) / 60000));
    const hours = Math.floor(minutes / 60);
    const duration = [hours && hours + ' ' + t('ч.'), (minutes % 60 || !hours) && (minutes % 60) + ' ' + t('мин.')]
        .filter(Boolean).join(' ');

    return t('АФК') + ' ' + duration + ': ' + (props.user.afkMessage || t('Отошёл, скоро вернусь'));
});
const detained = computed(() => props.global && props.user.isDetained
    && (!props.user.detentionReleaseAt || Date.parse(props.user.detentionReleaseAt) > props.now));
const injured = computed(() => props.global && Date.parse(props.user.injuryExpiresAt) > props.now);

function popup(event, width, height) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', `width=${width},height=${height},resizable=yes,scrollbars=yes`);
}
</script>

<template>
    <div class="info" :class="{ user_offline: !user.isOnline }" :data-who-uid="user.id">
        <span class="time">{{ displayTime }}</span>
        <button type="button" class="prv-btn" :title="t('Написать в приват')" :aria-label="t('Написать в приват')" @click="$emit('private', user.name)">
            <img :src="icons.private" alt="">
        </button>
        <img v-if="detained" class="player-status-icon" :src="icons.detention" width="13" height="13"
             :alt="t('Персонаж находится в темнице')" :title="t('Персонаж находится в темнице')">
        <a v-if="user.clanIcon && user.clanId" :href="urls.clanInfoBase + user.clanId"
           :title="t('Информация о клане')" @click="popup($event, 730, 700)">
            <img class="clan-icon" :src="user.clanIcon" :alt="user.clanName" :title="user.clanName" :style="{ opacity: user.isOnline ? 1 : .6 }">
        </a>
        <span v-else-if="user.clanName" class="clan-tag">[{{ user.clanName }}]</span>
        <a :href="user.infoUrl" target="_blank" rel="noopener" class="pnick" :class="{ user_offline: !user.isOnline }"
           :data-uid="user.id" :data-name="user.name" :title="t('Информация о персонаже')">{{ user.name }} [{{ user.lvl }}]</a>
        <img v-if="injured" class="player-status-icon" :src="icons.injury" width="10" height="10"
             :alt="t('У персонажа есть травма')" :title="t('У персонажа есть травма')">
        <a v-if="!global" :href="user.infoUrl" class="info-icon-link" :title="t('Информация о персонаже')" @click="popup($event, 930, 800)">
            <img :src="icons.info" width="10" height="10" :alt="t('Информация о персонаже')">
        </a>
        <img v-if="muteTitle" class="player-status-icon" :src="icons.mute" width="10" height="10" :title="muteTitle" :alt="t('Молчание')">
        <a v-if="global" :href="user.infoUrl" class="info-icon-link" :title="t('Информация о персонаже')" @click="popup($event, 930, 800)">
            <img :src="icons.info" width="10" height="10" :alt="t('Информация о персонаже')">
        </a>
        <img v-if="afkTitle" class="player-status-icon afk-icon" :src="icons.afk" width="20" height="8" :title="afkTitle" :alt="t('АФК')">
    </div>
</template>
