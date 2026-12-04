import { createApp } from 'vue';
import TrophyPage from './TrophyPage.vue';

const mount = document.getElementById('trophy-exchange-app');
const data = document.getElementById('trophy-exchange-data');

if (mount && data && window.GameActionRequest) {
    createApp(TrophyPage, { data: JSON.parse(data.textContent) }).mount(mount);
}
