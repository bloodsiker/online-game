import '../echo.js';
import { createApp } from 'vue';
import BattlePage from './BattlePage.vue';
import './critical-health.css';

const root = document.getElementById('battle-app');
const data = document.getElementById('battle-data');

if (root && data) {
    createApp(BattlePage, { initialBattle: JSON.parse(data.textContent) }).mount(root);
}
