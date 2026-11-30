import { createApp } from 'vue';
import WorldEventWidget from './WorldEventWidget.vue';

const mountPoint = document.getElementById('world-event-widget-app');
const widget = window.chatWorldEventWidget;

if (mountPoint && widget) {
    const app = createApp(WorldEventWidget, { widget });
    app.mount(mountPoint);
    window.addEventListener('pagehide', event => {
        if (!event.persisted) app.unmount();
    });
}
