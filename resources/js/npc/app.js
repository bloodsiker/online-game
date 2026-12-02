import { createApp } from 'vue';
import NpcPage from './NpcPage.vue';

const root = document.getElementById('npc-page-data');
if (root) createApp(NpcPage, { initialPage: JSON.parse(root.textContent) }).mount('#npc-page-app');
