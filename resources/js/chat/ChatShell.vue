<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { CHANNELS } from './channels.js';

const props = defineProps({ page: { type: Object, required: true } });
const { urls, labels, hasClan, hasParty } = props.page;

const channels = CHANNELS.filter(channel => (channel.slug !== 'clan' || hasClan) && (channel.slug !== 'party' || hasParty));
const whoTabs = [
    { type: 'online', icon: 'cht-area-icon.png', label: labels.whoLocation, title: labels.locationTitle },
    { type: 'party', icon: 'cht-party-icon.png', label: labels.party, title: labels.party },
    { type: 'friends', icon: 'cht-friends-icon.png', label: labels.friends, title: labels.friendsTitle },
    ...(hasClan ? [{ type: 'clan', icon: 'cht-party-icon.png', label: labels.clan, title: labels.clanTitle }] : []),
    { type: 'referrals', icon: 'cht-referals-icon.png', label: labels.referrals, title: labels.referralsTitle },
];

const selectedChannel = ref('main');
const whoTab = ref('online');
const fightlogOpen = ref(false);
const chatFrame = ref(null);
const bottomFrame = ref(null);
const whoFrame = ref(null);
const clockMode = ref(props.page.chatTime?.mode ?? 'server');
const clockTimezone = ref(props.page.chatTime?.timezone ?? 'Europe/Kyiv');
const fightlogState = computed(() => (fightlogOpen.value ? 'act' : 'inact'));
let availabilityTimer = null;

function post(frame, message) {
    frame?.contentWindow?.postMessage(message, window.location.origin);
}

function onFrameMessage(event) {
    if (event.origin !== window.location.origin) return;

    if (event.source === window.top && event.data?.type === 'chatTimeSettingsUpdated') {
        clockMode.value = event.data.mode;
        clockTimezone.value = event.data.timezone;
        post(chatFrame.value, { type: 'refreshChatMessageTimes' });
        post(whoFrame.value, { type: 'updateWhoTimezone', timezone: clockMode.value === 'local' ? clockTimezone.value : 'UTC' });
        post(bottomFrame.value, {
            type: 'updateChatClockTimezone',
            timezone: clockMode.value === 'local' ? clockTimezone.value : 'UTC',
        });
        return;
    }

    if (event.source === whoFrame.value?.contentWindow && event.data?.type === 'requestWhoTimezone') {
        post(whoFrame.value, { type: 'updateWhoTimezone', timezone: clockMode.value === 'local' ? clockTimezone.value : 'UTC' });
    }

    if (event.source === bottomFrame.value?.contentWindow && event.data?.type === 'openChatTimeSettings') {
        window.top.openChatTimeSettings?.({ mode: clockMode.value, timezone: clockTimezone.value });
    }
}

function changePreset(code) {
    const channel = CHANNELS.find(item => item.code === Number(code));
    if (!channel || !channels.includes(channel)) return;

    selectedChannel.value = channel.slug;
    post(chatFrame.value, { type: 'changeChannel', channel: channel.slug });
    post(bottomFrame.value, { type: 'setChannel', channel: channel.slug });
}

function selectWho(type) {
    if (!urls.who[type]) return;
    // Повторный клик по активной вкладке перезагружает список, как раньше.
    if (whoTab.value === type && whoFrame.value) whoFrame.value.src = urls.who[type];
    whoTab.value = type;
}

async function refreshAvailability() {
    const requestedAt = performance.now();
    try {
        const response = await fetch(urls.partyAvailability, { cache: 'no-store' });
        if (!response.ok) return;
        const data = await response.json();
        if (Boolean(data.has_party) !== hasParty || Boolean(data.has_clan) !== hasClan) {
            window.location.reload();
            return;
        }
        if (Number.isFinite(data.server_time_ms)) {
            post(bottomFrame.value, {
                type: 'syncChatClock',
                serverTimeMs: data.server_time_ms + (performance.now() - requestedAt) / 2,
            });
        }
    } catch {
        // Следующая проверка через 10 секунд.
    }
}

onMounted(() => {
    // Глобальные функции нужны соседним фреймам (кнопка «Приват» в поле ввода).
    window.chatChangePreset = changePreset;
    window.chatFrameSelect = selectWho;
    window.chatToggleFightlog = () => { fightlogOpen.value = !fightlogOpen.value; };
    window.addEventListener('message', onFrameMessage);
    availabilityTimer = window.setInterval(refreshAvailability, 10000);
});

onBeforeUnmount(() => {
    window.clearInterval(availabilityTimer);
    window.removeEventListener('message', onFrameMessage);
});
</script>

<template>
    <table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0">
        <tbody>
        <tr>
            <td width="100%">
                <table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0">
                    <tbody>
                    <tr>
                        <td width="41">
                            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
                                <tbody>
                                <tr height="61"><td><img src="/img/bg/chat/tbl-main_chat-left-top.gif" width="41" height="61" alt=""></td></tr>
                                <tr><td class="tbl-main_chat-left-center">&nbsp;</td></tr>
                                </tbody>
                            </table>
                        </td>
                        <td valign="top">
                            <table width="100%" border="0" height="100%" cellspacing="0" cellpadding="0">
                                <tbody>
                                <tr height="35">
                                    <td class="tbl-main_chat-top">
                                        <table width="100%" height="35" border="0" cellspacing="0" cellpadding="0" class="tbl-main_chat-top-left">
                                            <tbody>
                                            <tr height="35">
                                                <td height="35">
                                                    <div class="channel-tabs-container" style="width: 100%;">
                                                        <ul id="channel_tabs" :title="labels.channels">
                                                            <li v-for="channel in channels" :key="channel.slug"
                                                                class="channel" :class="{ selected: selectedChannel === channel.slug }"
                                                                :data-channel="channel.slug" :data-channel-code="channel.code"
                                                                @click="changePreset(channel.code)"><span class="ch settings"><span class="settings-color" :style="{ backgroundColor: channel.color }"></span><span class="settings-cover"></span></span><span class="text">{{ labels[channel.slug] }}</span></li>
                                                        </ul>
                                                    </div>
                                                </td>
                                                <td>&nbsp;</td>
                                                <td width="13"><img id="fightlog_but_IMGL" :src="`/img/bg/chat/4_left_${fightlogState}.png`" alt=""></td>
                                                <td id="fightlog_but_TD" width="50" :class="`tbl-main_chatchng-${fightlogOpen ? 'act' : 'ina'}-c`">
                                                    <a id="fightlog_but_A" href="#" :class="fightlogOpen ? 'tbl-main_chatchng-link' : 'tbl-main_chatchng-link_inact'"
                                                       @click.prevent="fightlogOpen = !fightlogOpen">{{ labels.fightLog }}</a>
                                                </td>
                                                <td width="20"><img id="fightlog_but_IMGR" :src="`/img/bg/chat/4_right_${fightlogState}.png`" alt=""></td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
                                            <tbody>
                                            <tr>
                                                <td valign="top">
                                                    <iframe id="chat-frame" ref="chatFrame" name="chat_text" height="100%" width="100%" frameborder="0" :src="urls.chatText"></iframe>
                                                </td>
                                                <td v-show="fightlogOpen" id="fightlog" width="330">
                                                    <iframe name="chat_log" scrolling="yes" :src="urls.chatLog" frameborder="0" height="100%" width="100%"></iframe>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </td>
                        <td width="335px" valign="top">
                            <table width="100%" border="0" height="100%" cellspacing="0" cellpadding="0">
                                <tbody>
                                <tr height="35">
                                    <td colspan="3" class="tbl-main_chat-top-right">
                                        <ul id="chat_user_list">
                                            <li v-for="tab in whoTabs" :key="tab.type"
                                                :class="[tab.type, { selected: whoTab === tab.type }]" :data-type="tab.type"
                                                :title="tab.title" @click="selectWho(tab.type)">
                                                <span class="icon"><img :src="`/img/bg/chat/${tab.icon}`" :alt="tab.label"></span>
                                                <span class="title">{{ tab.label }}</span>
                                            </li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="tbl-main_separator-v" width="3"><img src="/img/icon/d.gif" width="3" height="1" alt=""></td>
                                    <td valign="top" height="100%">
                                        <iframe id="who-frame" ref="whoFrame" height="100%" width="100%" scrolling="auto" frameborder="0" :src="urls.who[whoTab]"></iframe>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </td>
                        <td width="37" valign="top">
                            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
                                <tbody>
                                <tr height="61"><td><img src="/img/bg/chat/tbl-main_chat-right-top.gif" width="37" height="61" alt=""></td></tr>
                                <tr><td class="tbl-main_chat-right-center"><img src="/img/icon/d.gif" width="37" height="1" alt=""></td></tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </td>
        </tr>
        <tr style="height: 40px">
            <td colspan="2"><iframe id="bottom-frame" ref="bottomFrame" height="45px" width="100%" frameborder="0" :src="urls.chatAction"></iframe></td>
        </tr>
        </tbody>
    </table>
</template>
