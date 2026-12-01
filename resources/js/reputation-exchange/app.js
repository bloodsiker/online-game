import { createApp } from 'vue';
import ReputationExchangePage from './ReputationExchangePage.vue';

const mount = document.getElementById('reputation-exchange-app');
const data = document.getElementById('reputation-exchange-data');

if (mount && data && window.GameActionRequest) {
    createApp(ReputationExchangePage, JSON.parse(data.textContent)).mount(mount);
}
