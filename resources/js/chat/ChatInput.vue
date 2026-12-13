<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { channelCode } from './channels.js';
import { applyRecipient } from './recipient.js';
import { useChatClock } from './useChatClock.js';

const props = defineProps({ page: { type: Object, required: true } });
const { urls, labels, csrfToken } = props.page;

const IMG = '/img/bg/chat/';
const buttons = [
    { id: 'send_btn', name: 'send', width: 52, title: labels.send, action: send },
    { id: 'clear_btn', name: 'clear', width: 67, title: labels.clear, action: clearFeed },
    { id: 'smile_btn', name: 'smile', width: 68, title: labels.smiles, action: toggleSmiles, toggle: 'smile-pressed' },
    { id: 'priv_btn', name: 'priv', width: 68, title: labels.privateOnly, action: togglePrivateMode, toggle: 'priv-pressed-on' },
    { id: 'afk_btn', name: 'afk', width: 68, title: labels.afk, action: openAfkSettings, toggle: 'afk-pressed-on' },
    { id: 'info_btn', name: 'info', width: 68, title: labels.help, action: openHelp },
    { id: 'refresh_btn', name: 'refresh', width: 74, title: labels.refresh, action: refreshUsers },
];

const channel = ref(props.page.channel);
const message = ref('');
const input = ref(null);
const error = ref('');
const sending = ref(false);
const smilesOpen = ref(false);
const afkEnabled = ref(props.page.afk?.enabled === true);
const pointer = reactive({ hover: null, down: null });
const clock = useChatClock(props.page.clock);
let previousChannel = 'main';
let errorTimer = null;

function isToggled(button) {
    if (button.name === 'smile') return smilesOpen.value;
    if (button.name === 'priv') return channel.value === 'private';
    if (button.name === 'afk') return afkEnabled.value;
    return false;
}

function buttonSrc(button) {
    if (button.toggle && isToggled(button)) return `${IMG}${button.toggle}.gif`;
    if (pointer.down === button.id || (button.name === 'send' && sending.value)) return `${IMG}${button.name}-pressed.gif`;
    if (pointer.hover === button.id) return `${IMG}${button.name}-roll.gif`;
    return `${IMG}${button.name}-reg.gif`;
}

function showError(text) {
    try {
        window.top.systemInfo(text);
        return;
    } catch {
        // Нет главного окна — покажем ошибку прямо над полем ввода.
    }
    error.value = text;
    window.clearTimeout(errorTimer);
    errorTimer = window.setTimeout(() => { error.value = ''; }, 4000);
}

async function send() {
    const text = message.value.trim();
    return sendText(text);
}

async function sendText(text, preserveDraft = false) {
    if (!text || sending.value) {
        if (preserveDraft && sending.value) showError(labels.sendBusy);
        return false;
    }

    try { window.top.hideSmiles(); } catch { /* панели смайлов может не быть */ }
    sending.value = true;
    try {
        const response = await fetch(urls.send, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ message: text, channel: channel.value }),
        });
        const data = await response.json();
        if (data.ok) {
            if (data.afk) syncAfk(data.afk);
            if (!preserveDraft) message.value = keptPrivatePrefix(text);
            error.value = '';
            return true;
        }
        showError(data.error || data.message || labels.sendFailed);
    } catch {
        if (preserveDraft) showError(labels.sendFailed);
    } finally {
        sending.value = false;
    }
    return false;
}

// Настройка «Оставлять адресата привата»: после отправки prv[NAME] остаётся в поле для продолжения переписки.
function keptPrivatePrefix(text) {
    let enabled = true;
    try { enabled = window.top.gameSettings?.chat_keep_private_recipient !== false; } catch { /* другой origin */ }
    const match = enabled ? text.match(/^\s*prv\[([^\]]+)\]/i) : null;
    return match ? `prv[${match[1]}] ` : '';
}

function shareMapUrl(value) {
    let url;
    try { url = new URL(value); } catch { return false; }
    if (url.origin !== window.location.origin || !/^\/map\/[a-z0-9_-]+$/i.test(url.pathname)
        || !/^[1-9]\d*$/.test(url.searchParams.get('highlight_location') || '')) return false;
    return sendText(url.href, true);
}

function openHelp() {
    window.parent.postMessage({ type: 'openChatHelp' }, window.location.origin);
}

function openAfkSettings() {
    window.parent.postMessage({ type: 'openChatAfkSettings' }, window.location.origin);
}

// Ответ на /afk: обновляем кнопку и сообщаем главному окну (модалка держит то же состояние).
function syncAfk(state) {
    afkEnabled.value = state.enabled === true;
    try { window.top.syncChatAfkState?.(state); } catch { /* фрейм открыт без главного окна */ }
}

function clearFeed() {
    window.parent.postMessage({ type: 'clearChat' }, window.location.origin);
}

function refreshUsers() {
    window.parent.postMessage({ type: 'refreshWhoUsers' }, window.location.origin);
}

function toggleSmiles() {
    smilesOpen.value = !smilesOpen.value;
    try { window.top.toggleSmiles(); } catch { /* нет панели смайлов */ }
}

function togglePrivateMode() {
    try {
        if (channel.value !== 'private') {
            previousChannel = channel.value;
            window.parent.chatChangePreset(channelCode('private'));
        } else {
            window.parent.chatChangePreset(channelCode(previousChannel));
        }
    } catch { /* фрейм открыт без оболочки чата */ }
}

function focusEnd() {
    const element = input.value;
    element.focus();
    element.setSelectionRange(element.value.length, element.value.length);
}

function setRecipient(name, forcedMode) {
    const next = applyRecipient(message.value, name, forcedMode);
    if (next === null) return;
    message.value = next;
    input.value.value = next;
    focusEnd();
}

function insertAtCursor(code) {
    if (typeof code !== 'string') return;
    const element = input.value;
    const position = element.selectionStart ?? message.value.length;
    message.value = message.value.slice(0, position) + code + message.value.slice(position);
    element.value = message.value;
    element.focus();
    element.setSelectionRange(position + code.length, position + code.length);
}

function onMessage(event) {
    if (event.origin !== window.location.origin || !event.data?.type) return;
    const { type } = event.data;
    if (type === 'setChannel') channel.value = String(event.data.channel || 'main');
    else if (type === 'insertName') setRecipient(event.data.name);
    else if (type === 'insertPrivate') setRecipient(event.data.name, 'prv');
    else if (type === 'insertItem') insertAtCursor(event.data.code);
    else if (type === 'syncChatClock' && event.source === window.parent) clock.sync(event.data.serverTimeMs);
    else if (type === 'updateChatClockTimezone' && event.source === window.parent) clock.setTimezone(event.data.timezone);
    else if (type === 'chatAfkUpdated' && event.source === window.parent) afkEnabled.value = event.data.enabled === true;
}

function openClockSettings() {
    window.parent.postMessage({ type: 'openChatTimeSettings' }, window.location.origin);
}

onMounted(() => {
    window.chatShareMapUrl = shareMapUrl;
    window.addEventListener('message', onMessage);
    // Главное окно отжимает кнопку смайлов, когда закрывает панель.
    window.chatResetSmileBtn = () => { smilesOpen.value = false; };
});

onBeforeUnmount(() => {
    delete window.chatShareMapUrl;
    window.removeEventListener('message', onMessage);
    window.clearTimeout(errorTimer);
});
</script>

<template>
    <div v-show="error" id="chat-error">{{ error }}</div>
    <div>
        <table width="100%" height="45" border="0" cellspacing="0" cellpadding="0"
               style="background: url(/img/bg/chat/tbl-main_chat-bg.gif) repeat-x;">
            <tbody>
            <tr valign="top">
                <td width="106" id="chat_clock_container" style="background-image: url(/img/bg/chat/tbl-main_chat-clock-bg.gif)">
                    <button type="button" class="chat-clock-settings-button" aria-label="{{ labels.clockSettings }}" title="{{ labels.clockSettings }}" @click="openClockSettings">
                        <img src="/img/bg/chat/tbl-main_chat-clock-btn.gif" style="cursor: pointer; position: relative; top: 12px;" alt="">
                    </button>
                    <span id="chat_clock" class="game-time">{{ clock.text.value }}</span>
                </td>
                <td>
                    <form id="chat-form" @submit.prevent="send">
                        <input type="hidden" id="channel" name="channel" :value="channel">
                        <input type="image" src="/img/icon/d.gif" width="1" height="1" alt=""><br>
                        <input ref="input" v-model="message" type="text" name="message" id="message" maxlength="500"
                               autocomplete="off" :placeholder="labels.placeholder" @keydown.enter.prevent="send"><br>
                    </form>
                </td>
                <td width="30"><img src="/img/bg/chat/tbl-main_chat-bg-left.gif" width="30" height="43" alt=""></td>
                <td v-for="button in buttons" :key="button.id" :width="button.width" class="tbl-main_chat-btn">
                    <a href="#" @click.prevent="button.action">
                        <img :id="button.id" :src="buttonSrc(button)" :width="button.width" height="34" border="0" :title="button.title" alt=""
                             @mouseenter="pointer.hover = button.id"
                             @mouseleave="pointer.hover = null; pointer.down = null"
                             @mousedown="pointer.down = button.id"
                             @mouseup="pointer.down = null">
                    </a>
                </td>
                <td width="15"><img src="/img/bg/chat/tbl-main_chat-bg-right.gif" width="15" height="43" alt=""></td>
            </tr>
            </tbody>
        </table>
    </div>
</template>
