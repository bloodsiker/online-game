<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { visiblePoll } from '../shared/timers.js';
import WhoPlayer from './WhoPlayer.vue';

const props = defineProps({
    page: { type: Object, required: true },
});
const { icons, urls, viewerId } = props.page;
const t = window.gameTranslate;
const now = ref(Date.now());
const timezone = ref(props.page.chatTime?.mode === 'local' ? props.page.chatTime.timezone : 'UTC');
// Presence members who authenticated before this update may still have only HH:mm.
const initialTimestamps = new Map([...props.page.onlineUsers, ...props.page.locationUsers]
    .map(user => [Number(user.id), user.last_online_at ?? user.lastOnlineAt ?? null]));
const snapshot = shallowRef(null);
const localSnapshot = shallowRef({
    locationId: props.page.viewerLocationId,
    users: props.page.locationUsers.map(normalize),
});
const serverOnline = shallowRef(props.page.onlineUsers.map(normalize));
const liveUsers = computed(() => new Map(snapshot.value?.users.map(user => [user.id, user])));
const online = computed(() => serverOnline.value.map(user => {
    const live = liveUsers.value.get(user.id);
    if (!live) return user;

    const useLiveTime = live.lastOnlineAt && (!user.lastOnlineAt || Date.parse(live.lastOnlineAt) > Date.parse(user.lastOnlineAt));
    return {
        ...live,
        isOnline: true,
        time: useLiveTime ? live.time : user.time,
        lastOnlineAt: useLiveTime ? live.lastOnlineAt : user.lastOnlineAt,
    };
}));
const local = computed(() => {
    const nowSeconds = Math.floor(now.value / 1000);
    const onlineById = new Map(online.value.map(user => [user.id, user]));
    if (onlineById.get(viewerId)?.isDetained) return [];

    const recentLocalUsers = localSnapshot.value.users
        .filter(user => user.locationPresenceExpiresAt === null || user.locationPresenceExpiresAt >= nowSeconds)
        .map(user => onlineById.get(user.id) ?? { ...user, isOnline: false })
        .filter(user => !user.isDetained);
    if (!snapshot.value) return recentLocalUsers;

    const viewer = liveUsers.value.get(viewerId);
    const { viewerLocationId } = snapshot.value;
    const lastLocal = localSnapshot.value.locationId === viewerLocationId ? recentLocalUsers : [];
    if (viewer?.locationId !== viewerLocationId) return lastLocal;
    if (!viewer.locationScope) return [];

    const present = online.value.filter(user =>
        liveUsers.value.has(user.id) && !user.isDetained
        && user.locationId === viewerLocationId && user.locationScope === viewer.locationScope,
    );
    return [...present, ...lastLocal.filter(user => !liveUsers.value.has(user.id))];
});
const locationCount = computed(() => local.value.filter(user => user.isOnline).length);
let timer;
let refreshRequest = null;

function normalize(user) {
    return {
        id: Number(user.id),
        name: user.name,
        lvl: Number(user.lvl || 0),
        time: user.time || '--:--',
        lastOnlineAt: user.last_online_at ?? user.lastOnlineAt ?? initialTimestamps.get(Number(user.id)) ?? null,
        locationPresenceExpiresAt: user.location_presence_expires_at ?? user.locationPresenceExpiresAt ?? null,
        locationId: Number(user.location_id || 0),
        locationScope: user.location_scope ?? null,
        isOnline: user.is_online ?? user.isOnline,
        clanName: user.clan_name ?? user.clanName,
        clanIcon: user.clan_icon ?? user.clanIcon,
        clanId: user.clan_id ?? user.clanId,
        chatMuteTitle: user.chat_mute_title ?? user.chatMuteTitle,
        chatMuteExpiresAt: user.chat_mute_expires_at ?? user.chatMuteExpiresAt,
        isDetained: user.is_detained ?? user.isDetained,
        detentionReleaseAt: user.detention_release_at ?? user.detentionReleaseAt,
        injuryExpiresAt: user.injury_expires_at ?? user.injuryExpiresAt,
        afkSince: user.afk_since ?? user.afkSince ?? null,
        afkMessage: user.afk_message ?? user.afkMessage ?? null,
        infoUrl: urls.infoBase + Number(user.id),
    };
}

function receive(event) {
    if (event.origin !== window.location.origin) return;
    if (event.source === window.parent && event.data?.type === 'refreshWhoUsers') {
        void refreshUsers();
        return;
    }
    if (event.source === window.parent && event.data?.type === 'updateWhoTimezone' && typeof event.data.timezone === 'string') {
        timezone.value = event.data.timezone;
        return;
    }
    if (!Array.isArray(event.data?.users)) return;
    if (event.data.type === 'onlinePresenceSnapshot' && event.source === window.top) {
        const viewerLocationId = Number(event.data.viewerLocationId);
        const users = event.data.users.map(normalize);
        const previous = liveUsers.value;
        const refresh = viewerLocationId !== snapshot.value?.viewerLocationId
            || users.length !== previous.size
            || users.some(user => !previous.has(user.id));
        snapshot.value = users.length ? { viewerLocationId, users } : null;
        if (refresh) void refreshUsers();
    } else if (event.data.type === 'locationUsers' && event.source?.frameElement?.id === 'game-frame') {
        localSnapshot.value = {
            locationId: Number(event.data.locationId),
            users: event.data.users.map(normalize),
        };
    }
}

async function refreshUsers() {
    if (!urls.refresh || refreshRequest) return;
    const request = new AbortController();
    refreshRequest = request;
    const previousLocation = localSnapshot.value;
    try {
        const response = await fetch(urls.refresh, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            signal: request.signal,
        });
        if (!response.ok) return;
        const data = await response.json();
        if (request.signal.aborted || !Array.isArray(data.onlineUsers) || !Array.isArray(data.locationUsers)) return;
        if (localSnapshot.value === previousLocation) {
            localSnapshot.value = { locationId: Number(data.viewerLocationId), users: data.locationUsers.map(normalize) };
        }
        serverOnline.value = data.onlineUsers.map(normalize);
        now.value = Date.now();
    } catch {
        // Keep the current list available if the refresh fails.
    } finally {
        refreshRequest = null;
    }
}

function sendPrivate(name) {
    const bottom = window.parent.document.getElementById('bottom-frame');
    bottom?.contentWindow?.postMessage({ type: 'insertPrivate', name }, window.location.origin);
}

onMounted(() => {
    window.addEventListener('message', receive);
    window.parent.postMessage({ type: 'requestWhoTimezone' }, window.location.origin);
    window.top.postMessage({ type: 'requestOnlinePresence' }, window.location.origin);
    timer = visiblePoll(() => {
        now.value = Date.now();
        void refreshUsers();
    }, 15000);
    window.initPlayerMenu({
        myUserId: viewerId,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,
        ignoredIds: props.page.ignoredIds,
        friendsAddUrl: urls.friendsAdd,
        ignoreAddUrl: urls.ignoreAdd,
        ignoreRemoveBase: urls.ignoreRemoveBase,
        infoUrlBase: urls.infoBase,
        tradeInviteUrl: urls.tradeInvite,
        sendPrivate,
        selector: 'a.pnick[data-uid]',
    });
});

onBeforeUnmount(() => {
    refreshRequest?.abort();
    window.removeEventListener('message', receive);
    timer?.();
});
</script>

<template>
    <table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0" role="presentation">
        <tbody>
            <tr class="lgb" style="vertical-align: top">
                <td width="1%" class="lgb-left" style="background-position-y: -5px"><img :src="icons.spacer" width="15" height="1" alt=""></td>
                <td>
                    <h2 class="who-counter">{{ t('На локации:') }} <span id="location-count">{{ locationCount }}</span></h2>
                    <div id="location-users">
                        <WhoPlayer v-for="user in local" :key="user.id" :user="user" :icons="icons" :urls="urls" :now="now" :timezone="timezone" @private="sendPrivate" />
                    </div>
                    <br>
                    <div class="rep-divider" aria-hidden="true"></div>
                    <h2 class="who-counter">{{ t('Онлайн:') }} <span id="global-online-count">{{ online.length }}</span></h2>
                    <div id="online-users">
                        <WhoPlayer v-for="user in online" :key="user.id" :user="user" :icons="icons" :urls="urls" :now="now" :timezone="timezone" global @private="sendPrivate" />
                    </div>
                </td>
                <td width="1%" class="lgb-right" style="background-position-y: -5px"><img :src="icons.spacer" width="15" height="1" alt=""></td>
            </tr>
        </tbody>
    </table>
    <footer id="td_user_count" class="who-footer">
        <b>{{ t('Онлайн:') }}</b> <b id="chat_user_count" style="color:#f00">{{ online.length }}</b>
    </footer>
</template>
