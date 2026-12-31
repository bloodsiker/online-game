import { visiblePoll } from '../shared/timers.js';
// Подписки ленты чата на Reverb (Echo живёт в главном окне) с откатом на опрос раз в 5 секунд.
const CREATED = '.chat.message.created';
const EXPIRED = '.chat.message.expired';
const INVALIDATED = '.chat.messages.invalidated';
const NOTIFICATION = '.player.notification.available';
const WORLD_EVENT = '.world-event.state.changed';

export function createChatRealtime({ realtime, ignoredUserIds, getChannel, handlers }) {
    let initialized = false;
    let stopped = false;
    let current = { name: null, channel: null };
    let extra = { name: null, channel: null };
    let personal = null;
    let system = null;
    let syncTimer = null;
    let fullSyncPending = false;
    let reconnectSyncPending = false;
    let fallbackTimer = null;
    let initTimer = null;
    let reconnectRequired = false;

    const echo = () => {
        try { return window.top?.Echo ?? null; } catch { return null; }
    };

    function channelName(slug) {
        if (slug === 'main') return 'chat.main';
        if (slug === 'trade') return 'chat.trade';
        if (slug === 'location' && realtime.mapId) return `chat.location.${realtime.mapId}`;
        if (slug === 'clan' && realtime.clanId) return `chat.clan.${realtime.clanId}`;
        if (slug === 'party' && realtime.partyId) return `chat.party.${realtime.partyId}`;
        return null;
    }

    // В основном чате показываются и сообщения клана — слушаем клановый канал рядом с основным.
    const extraChannelName = (slug) => (slug === 'main' && realtime.clanId ? `chat.clan.${realtime.clanId}` : null);

    function scheduleSync(full, reconnect = false) {
        fullSyncPending = fullSyncPending || full;
        reconnectSyncPending = reconnectSyncPending || reconnect;
        window.clearTimeout(syncTimer);
        syncTimer = window.setTimeout(() => {
            syncTimer = null;
            const runFull = fullSyncPending;
            const notifyNew = reconnectSyncPending;
            fullSyncPending = false;
            reconnectSyncPending = false;
            handlers.fetch(!runFull, notifyNew);
        }, 50);
    }

    const onMessage = () => scheduleSync(false);
    const onInvalidated = () => scheduleSync(true);
    const onExpired = (event) => handlers.expire(event);
    const onWorldEvent = () => handlers.worldEventChanged();
    const onNotification = () => handlers.notification();

    function startFallback() {
        if (fallbackTimer || stopped) return;
        fallbackTimer = visiblePoll(handlers.poll, 5000);
    }

    function stopFallback() {
        fallbackTimer?.();
        fallbackTimer = null;
    }

    function subscribeCurrent() {
        const client = echo();
        if (!client) return;

        const slug = getChannel();
        const nextName = channelName(slug);
        if (nextName !== current.name) {
            if (current.channel) {
                current.channel.stopListening(CREATED, onMessage);
                client.leave(current.name);
            }
            current = { name: nextName, channel: nextName ? client.private(nextName).listen(CREATED, onMessage) : null };
        }

        const nextExtra = extraChannelName(slug);
        if (nextExtra !== extra.name) {
            // Если этот канал теперь основной (вкладка «Клан»), его обработчик не снимаем.
            if (extra.channel && extra.name !== current.name) extra.channel.stopListening(CREATED, onMessage);
            extra = { name: nextExtra, channel: nextExtra ? client.private(nextExtra).listen(CREATED, onMessage) : null };
        }
    }

    function start() {
        if (initialized || stopped) return;

        const client = echo();
        try { window.top.GameAudio?.watchChat(client, realtime, ignoredUserIds); } catch { /* звуки необязательны */ }
        if (!client || !realtime.userId) {
            startFallback();
            initTimer = window.setTimeout(start, 1000);
            return;
        }

        initialized = true;
        personal = client.private(`App.Models.User.${realtime.userId}`)
            .listen(NOTIFICATION, onNotification)
            .listen(CREATED, onMessage)
            .listen(EXPIRED, onExpired)
            .listen(INVALIDATED, onInvalidated);
        system = client.private('chat.system')
            .listen(CREATED, onMessage)
            .listen(EXPIRED, onExpired)
            .listen(WORLD_EVENT, onWorldEvent);
        subscribeCurrent();

        const connection = client.connector?.pusher?.connection ?? null;
        if (!connection) {
            startFallback();
            return;
        }

        connection.bind('connected', () => {
            handlers.notification();
            stopFallback();
            scheduleSync(reconnectRequired, reconnectRequired);
            handlers.worldEvent();
            reconnectRequired = false;
        });
        ['disconnected', 'unavailable', 'failed'].forEach((state) => connection.bind(state, () => {
            reconnectRequired = true;
            startFallback();
        }));

        if (connection.state === 'connected') {
            handlers.notification();
            stopFallback();
            scheduleSync(false);
            handlers.worldEvent();
        } else {
            window.setTimeout(() => {
                if (connection.state !== 'connected') startFallback();
            }, 3000);
        }
    }

    function stop() {
        stopped = true;
        const client = echo();
        stopFallback();
        window.clearTimeout(syncTimer);
        window.clearTimeout(initTimer);

        if (personal) {
            personal.stopListening(NOTIFICATION, onNotification);
            personal.stopListening(CREATED, onMessage);
            personal.stopListening(EXPIRED, onExpired);
            personal.stopListening(INVALIDATED, onInvalidated);
        }
        if (system) {
            system.stopListening(CREATED, onMessage);
            system.stopListening(EXPIRED, onExpired);
            system.stopListening(WORLD_EVENT, onWorldEvent);
            client?.leave('chat.system');
        }
        if (extra.channel) {
            extra.channel.stopListening(CREATED, onMessage);
            if (extra.name) client?.leave(extra.name);
        }
        if (current.channel) {
            current.channel.stopListening(CREATED, onMessage);
            if (current.name) client?.leave(current.name);
        }
    }

    return { start, stop, subscribeCurrent };
}
