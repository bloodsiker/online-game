import { createApp } from 'vue';
import PartyPage from './PartyPage.vue';
const root = document.getElementById('party-app');
const data = document.getElementById('party-data');
if (root && data && window.GameActionRequest) createApp(PartyPage, JSON.parse(data.textContent)).mount(root);
