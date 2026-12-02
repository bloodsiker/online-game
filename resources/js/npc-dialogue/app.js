import { createApp } from 'vue';
import NpcDialoguePage from './NpcDialoguePage.vue';

const root = document.getElementById('npc-dialogue-data');

if (root) {
    createApp(NpcDialoguePage, { initialPage: JSON.parse(root.textContent) }).mount('#npc-dialogue-app');
}
