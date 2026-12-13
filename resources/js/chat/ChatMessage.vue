<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { hydrateLinkTitles } from './linkTitles.js';

const props = defineProps({
    msg: { type: Object, required: true },
    urls: { type: Object, required: true },
});

const t = (key) => window.gameTranslate(key);
const CHANNEL_CLASSES = { clan: 'msg-ch-clan', trade: 'msg-ch-trade', location: 'msg-ch-location', party: 'msg-ch-party' };
// У системных типов нет отправителя — показываем только текст (с иконкой, если есть).
const ICONS = { system: ['msg-system-icon', '★'], appearance: ['msg-system-icon', '★'], information: ['msg-information-icon', '✔'], quest_item: ['msg-quest_item-icon', '✦'] };
const CONTENT_ONLY = new Set([
    'system', 'appearance', 'information', 'quest_item', 'world_event', 'clan_boss', 'boss_defeat', 'party_invite',
    'party_notice', 'clan_invite', 'player_trade_invite', 'quest', 'loot', 'news',
]);

const root = ref(null);
const classes = computed(() => ['message', `msg-${props.msg.type}`, CHANNEL_CLASSES[props.msg.channel]]);
const icon = computed(() => ICONS[props.msg.type] ?? null);
const contentOnly = computed(() => CONTENT_ONLY.has(props.msg.type));
const isPrivate = computed(() => props.msg.type === 'private');
const showArrow = computed(() => isPrivate.value || props.msg.type === 'mention');
const sender = computed(() => ({
    id: props.msg.sender_id, name: props.msg.sender_name, level: props.msg.sender_level,
    clanId: props.msg.sender_clan_id, clanIcon: props.msg.sender_clan_icon,
}));
const target = computed(() => ({
    id: props.msg.target_user_id, name: props.msg.target_name, level: props.msg.target_level,
    clanId: props.msg.target_clan_id, clanIcon: props.msg.target_clan_icon,
}));

const clanUrl = (clanId) => props.urls.clanInfoBase + Number(clanId);
const openClan = (clanId) => window.chatOpenClanInfo(clanUrl(clanId));
const openUser = (userId) => window.chatOpenUserInfo(userId);
const reply = (name) => window.replyToUser(name);
// В привате клик по нику сразу готовит ответ в приват (prv[NAME]) собеседнику, а не to[NAME].
const pickPlayer = (player) => (isPrivate.value
    ? reply(props.msg.reply_to || player.name)
    : window.chatPlayerClick(Number(player.id), player.name));

onMounted(() => hydrateLinkTitles(root.value));
watch(() => props.msg.content, () => queueMicrotask(() => root.value && hydrateLinkTitles(root.value)), { flush: 'post' });
</script>

<template>
    <div ref="root" :class="classes" :data-id="msg.id" :data-expires-at="msg.expires_at || null">
        <small v-if="isPrivate && msg.reply_to" class="msg-time-reply" :title="`${t('Ответить')} ${msg.reply_to}`"
               @click="reply(msg.reply_to)">{{ msg.time }}</small>
        <small v-else>{{ msg.time }}</small>{{ showArrow ? ' » ' : ' ' }}

        <template v-if="contentOnly">
            <template v-if="icon"><span :class="icon[0]">{{ icon[1] }}</span>{{ ' ' }}</template>
            <span class="msg-content" v-html="msg.content"></span>
        </template>

        <template v-else>
            <a v-if="sender.clanIcon && sender.clanId" :href="clanUrl(sender.clanId)" :title="t('Информация о клане')"
               @click.prevent="openClan(sender.clanId)"><img :src="sender.clanIcon" class="chat-clan-icon" width="13" height="13" alt=""></a>
            <a href="#" :class="isPrivate ? 'player-link n prv-name' : 'player-link n'" :data-uid="sender.id" :data-name="sender.name"
               @click.prevent="pickPlayer(sender)">{{ sender.name }}</a>
            <template v-if="sender.level">{{ ' ' }}<small class="chat-level">[{{ sender.level }}]</small></template>{{ ' ' }}
            <a href="#" :title="t('Информация о персонаже')" @click.prevent="openUser(sender.id)"><img
                src="/main/images/player_info.gif" width="10" height="10" align="absmiddle" alt=""></a>{{ isPrivate ? ' ' : '' }}<span
                v-if="isPrivate" class="chat-private-recipient">»{{ ' ' }}<a v-if="target.clanIcon && target.clanId"
                    :href="clanUrl(target.clanId)" :title="t('Информация о клане')" @click.prevent="openClan(target.clanId)"><img
                    :src="target.clanIcon" class="chat-clan-icon" width="13" height="13" alt=""></a>{{ target.clanIcon && target.clanId ? ' ' : '' }}<a
                    v-if="target.id && target.name" href="#" class="player-link n prv-name" :data-uid="target.id" :data-name="target.name"
                    @click.prevent="pickPlayer(target)">{{ target.name }}</a><span v-else class="prv-name">{{ target.name || '?' }}</span><template
                    v-if="target.level">{{ ' ' }}<small class="chat-level">[{{ target.level }}]</small></template><template
                    v-if="target.id">{{ ' ' }}<a href="#" :title="t('Информация о персонаже')" @click.prevent="openUser(target.id)"><img
                    src="/main/images/player_info.gif" width="10" height="10" align="absmiddle" alt=""></a></template></span>{{ isPrivate ? ' ' : ' ' }}<span
                class="msg-content" v-html="msg.content"></span>
        </template>
    </div>
</template>
