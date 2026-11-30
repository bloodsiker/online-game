import { createApp } from 'vue';
import LocalEvents from './LocalEvents.vue';
import './local-events.css';

const root = document.getElementById('local-events-host');
const data = document.getElementById('local-events-data');

if (root && data) {
    const app = createApp(LocalEvents, JSON.parse(data.textContent));
    app.mount(root);
    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) app.unmount();
    }, { once: true });
}
