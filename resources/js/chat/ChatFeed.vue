<script setup>
import { nextTick, onBeforeUnmount, onMounted, shallowRef } from 'vue';
import { everySecond, visiblePoll } from '../shared/timers.js';
import ChatMessage from './ChatMessage.vue';
import { createChatRealtime } from './chatRealtime.js';

const props = defineProps({
    page: { type: Object, required: true },
    worldEvents: { type: Object, required: true },
});
const { urls, csrfToken, realtime, ignoredUserIds } = props.page;

const MAX_MESSAGES = 120;
const messages = shallowRef(sortById(props.page.messages));
// Личные уведомления держатся в ленте при смене канала и полной синхронизации до своего срока.
const notifications = new Map();
const dismissedNotifications = new Set();
const clearedThroughByChannel = new Map();
let channel = props.page.channel;
let lastMessageId = maxId(messages.value);
let expirationTimer = null;
let notificationTimer = null;

function sortById(list) {
    return [...list].sort((a, b) => a.id - b.id);
}

function maxId(list) {
    return list.reduce((max, msg) => Math.max(max, msg.id), 0);
}

function clearedThrough() {
    return clearedThroughByChannel.get(channel) ?? 0;
}

function clearMessages() {
    const cutoff = Math.max(clearedThrough(), lastMessageId, maxId(messages.value));
    messages.value.forEach(({ id }) => {
        if (notifications.has(id)) dismissedNotifications.add(id);
    });
    clearedThroughByChannel.set(channel, cutoff);
    lastMessageId = cutoff;
    messages.value = [];
}

const isExpired = (msg, now = Date.now()) => Boolean(msg.expires_at) && Date.parse(msg.expires_at) <= now;
const isAtBottom = () => window.innerHeight + window.scrollY >= document.body.scrollHeight - 80;
const scrollToBottom = () => window.scrollTo(0, document.body.scrollHeight);

function setMessages(list, { scroll }) {
    messages.value = list.slice(-MAX_MESSAGES);
    if (scroll) nextTick(scrollToBottom);
}

// Полная синхронизация: лента = ответ сервера + ещё живые личные уведомления.
function syncMessages(serverMessages, notifyNew) {
    const atBottom = isAtBottom();
    const cutoff = clearedThrough();
    const byId = new Map(serverMessages.filter(msg => msg.id > cutoff && !dismissedNotifications.has(msg.id)).map(msg => [msg.id, msg]));
    notifications.forEach((msg, id) => {
        if (isExpired(msg)) notifications.delete(id);
        else if (!dismissedNotifications.has(id) && !byId.has(id)) byId.set(id, msg);
    });

    const known = new Set(messages.value.map(msg => msg.id));
    const added = [...byId.keys()].some(id => !known.has(id));
    // Обновляем поля с сервера (например, локальное время), сохраняя клиентскую гидратацию ссылок.
    const current = new Map(messages.value.map(msg => [msg.id, msg]));
    const next = sortById([...byId.values()].map(msg => ({ ...(current.get(msg.id) ?? {}), ...msg })));
    if (notifyNew) {
        next.filter(msg => msg.id > lastMessageId && !known.has(msg.id) && !isExpired(msg)).forEach(notifySound);
    }
    lastMessageId = Math.max(cutoff, maxId(next));
    setMessages(next, { scroll: added && atBottom });
}

function appendMessages(serverMessages, { personalNotifications = false } = {}) {
    const atBottom = isAtBottom();
    const known = new Set(messages.value.map(msg => msg.id));
    const cutoff = clearedThrough();
    const fresh = serverMessages.filter(msg =>
        (personalNotifications || msg.id > cutoff)
        && !dismissedNotifications.has(msg.id)
        && !known.has(msg.id) && known.add(msg.id),
    );

    serverMessages.forEach((msg) => { lastMessageId = Math.max(lastMessageId, msg.id); });
    fresh.forEach(notifySound);
    if (fresh.length) setMessages(sortById([...messages.value, ...fresh]), { scroll: atBottom });
}

function notifySound(msg) {
    try {
        window.top.GameAudio?.message({
            message_id: msg.id, type: msg.type, channel: msg.channel, sender_user_id: msg.sender_id,
            target_user_id: msg.target_user_id, target_name: msg.target_name,
        });
    } catch { /* звуки необязательны */ }
}

async function fetchMessages(incremental, notifyNew = false) {
    const requestedChannel = channel;
    const params = new URLSearchParams({ channel: requestedChannel });
    if (incremental && lastMessageId > 0) params.set('after_id', String(lastMessageId));

    try {
        const response = await fetch(`${urls.messages}?${params}`, { headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken } });
        const data = await response.json();
        // Ответ для уже закрытой вкладки не смешиваем с новой.
        if (requestedChannel !== channel || !Array.isArray(data)) return false;
        if (incremental) appendMessages(data);
        else syncMessages(data, notifyNew);
        return true;
    } catch {
        return false;
    }
}

function removeMessage(id) {
    messages.value = messages.value.filter(msg => msg.id !== id);
    lastMessageId = Math.max(clearedThrough(), maxId(messages.value));
}

function removeExpired() {
    const now = Date.now();
    if (!messages.value.some(msg => isExpired(msg, now))) return;
    messages.value = messages.value.filter(msg => !isExpired(msg, now));
    lastMessageId = Math.max(clearedThrough(), maxId(messages.value));
}

function handleExpiration(event) {
    if (!event?.message_id || (event.preserve_in_private && channel === 'private')) return;
    const id = Number(event.message_id);
    if (messages.value.some(msg => msg.id === id)) removeMessage(id);
}

// ---- Мировые события (виджет над лентой) ----
let worldEventTimer = null;
let worldEventRequest = 0;
let worldEventApplied = 0;

function notifyTopWorldEvents() {
    try { window.top.dispatchEvent(new Event('world-event-state-changed')); } catch { /* нет главного окна */ }
}

async function syncWorldEvents() {
    const request = ++worldEventRequest;
    try {
        const response = await fetch(urls.worldEvents, {
            credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) return;
        const events = await response.json();
        if (!Array.isArray(events) || request < worldEventApplied) return;
        worldEventApplied = request;
        props.worldEvents.events = events;
        props.worldEvents.updates.dispatchEvent(new CustomEvent('update', { detail: events }));
        notifyTopWorldEvents();
    } catch { /* следующая синхронизация по событию или опросу */ }
}

function scheduleWorldEventSync() {
    window.clearTimeout(worldEventTimer);
    worldEventTimer = window.setTimeout(() => {
        worldEventTimer = null;
        syncWorldEvents();
    }, 50);
}
props.worldEvents.refresh = scheduleWorldEventSync;

// ---- Доставка личных уведомлений (player-notifications.js) ----
const notificationDelivery = window.createPlayerNotificationDelivery({
    pendingUrl: urls.notificationsPending,
    acknowledgeUrl: urls.notificationsAcknowledge,
    csrfToken,
    show(list) {
        list.forEach((msg) => notifications.set(msg.id, msg));
        const previousLastId = lastMessageId;
        appendMessages(list, { personalNotifications: true });
        // Уведомление может обогнать обычную загрузку — не пропускаем сообщения между ними.
        lastMessageId = previousLastId;
    },
    isDisplayed: (id) => dismissedNotifications.has(Number(id)) || messages.value.some(msg => msg.id === Number(id)),
});

const chatRealtime = createChatRealtime({
    realtime,
    ignoredUserIds,
    getChannel: () => channel,
    handlers: {
        fetch: fetchMessages,
        poll: () => {
            fetchMessages(true);
            syncWorldEvents();
        },
        expire: handleExpiration,
        notification: () => notificationDelivery.sync(),
        worldEvent: scheduleWorldEventSync,
        worldEventChanged: () => {
            scheduleWorldEventSync();
            notifyTopWorldEvents();
        },
    },
});

// ---- Команды от соседних фреймов ----
async function changeChannel(next) {
    if (!next || next === channel) return;
    channel = next;
    messages.value = [];
    lastMessageId = clearedThrough();
    chatRealtime.subscribeCurrent();
    if (await fetchMessages(false)) nextTick(scrollToBottom);
}

function onFrameMessage(event) {
    if (event.origin !== window.location.origin || !event.data?.type) return;
    if (event.source !== window.parent) return;
    if (event.data.type === 'refreshChatMessageTimes') fetchMessages(false);
    else if (event.data.type === 'changeChannel') changeChannel(String(event.data.channel));
    // Кнопка «Очистить»: убираем показанное, новые сообщения продолжают приходить.
    else if (event.data.type === 'clearChat') clearMessages();
}

function stopAll() {
    notificationDelivery.stop();
    chatRealtime.stop();
    notificationTimer?.();
    expirationTimer?.();
    window.clearTimeout(worldEventTimer);
}

onMounted(() => {
    window.addEventListener('message', onFrameMessage);
    window.addEventListener('beforeunload', stopAll);
    notificationDelivery.sync();
    notificationTimer = visiblePoll(notificationDelivery.sync, 30000);
    chatRealtime.start();
    removeExpired();
    expirationTimer = everySecond(removeExpired);
    if (document.readyState === 'complete') scrollToBottom();
    else window.addEventListener('load', scrollToBottom, { once: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('message', onFrameMessage);
    window.removeEventListener('beforeunload', stopAll);
    stopAll();
});
</script>

<template>
    <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
        <tbody>
        <tr>
            <td width="1%" class="lgb-left"><img src="/img/icon/d.gif" width="14" height="1" alt=""><br></td>
            <td width="100%" class="lgb" valign="top">
                <div id="content" class="chat-area lgb">
                    <ChatMessage v-for="msg in messages" :key="msg.id" :msg="msg" :urls="urls" />
                </div>
            </td>
            <td width="1%" class="lgb-right"><img src="/img/icon/d.gif" width="15" height="1" alt=""><br></td>
        </tr>
        </tbody>
    </table>
</template>
