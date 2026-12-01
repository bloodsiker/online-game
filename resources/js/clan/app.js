import { createApp } from 'vue';
import ClanApp from './ClanApp.vue';
import './clan.css';

const mount = document.getElementById('clan-app');
const data = document.getElementById('clan-data');

if (mount && data && window.GameActionRequest) {
    createApp(ClanApp, JSON.parse(data.textContent)).mount(mount);
}
