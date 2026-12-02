import { createApp } from 'vue';
import ChatFeed from './ChatFeed.vue';
import WorldEventWidget from '../world-event-widget/WorldEventWidget.vue';
import { readPageData } from './channels.js';
import { installFeedActions } from './feedActions.js';
import './feed.css';
import { configureInternalLinks } from './linkTitles.js';

const root = document.getElementById('chat-feed-app');
const page = readPageData('chat-feed-data');

if (root && page) {
    configureInternalLinks(page.internalLinkHosts);
    installFeedActions({ userInfoBase: page.urls.userInfoBase });

    // Общий объект ленты и виджета мировых событий: лента обновляет события, виджет их показывает.
    const worldEvents = window.chatWorldEventWidget = {
        events: page.activeWorldEvents,
        pageUrl: page.urls.eventsPage,
        updates: new EventTarget(),
        refresh: () => {},
    };

    const apps = [createApp(ChatFeed, { page, worldEvents })];
    apps[0].mount(root);

    const widgetRoot = document.getElementById('world-event-widget-app');
    if (widgetRoot) {
        apps.push(createApp(WorldEventWidget, { widget: worldEvents }));
        apps[1].mount(widgetRoot);
    }

    // Контекстное меню персонажа (ПКМ по нику), общий скрипт с фреймом «Кто в игре».
    window.initPlayerMenu?.({
        myUserId: page.userId,
        csrfToken: page.csrfToken,
        ignoredIds: page.ignoredUserIds,
        friendsAddUrl: page.urls.friendsAdd,
        ignoreAddUrl: page.urls.ignoreAdd,
        ignoreRemoveBase: page.urls.ignoreRemoveBase,
        infoUrlBase: page.urls.userInfoBase,
        tradeInviteUrl: page.urls.tradeInvite,
        sendPrivate: window.replyToUser,
        selector: 'a.player-link[data-uid]',
    });

    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) apps.forEach(app => app.unmount());
    });
}
