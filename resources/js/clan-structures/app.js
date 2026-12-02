import { createApp } from 'vue';
import ClanStructurePage from './ClanStructurePage.vue';
const root = document.getElementById('clan-structure-app');
const data = document.getElementById('clan-structure-data');
if (root && data && window.GameActionRequest) createApp(ClanStructurePage, { initialPage:JSON.parse(data.textContent) }).mount(root);
