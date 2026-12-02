import { createApp } from 'vue';

export function mountGamePage(component) {
    const mount = document.getElementById('game-page-app');
    const data = document.getElementById('game-page-data');
    if (mount && data) createApp(component, { initialPage: JSON.parse(data.textContent) }).mount(mount);
}
