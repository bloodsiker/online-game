import { createApp } from 'vue';
import LocationLoot from './LocationLoot.vue';

const root = document.getElementById('location-loot-app');
const data = document.getElementById('location-loot-data');

if (root && data) createApp(LocationLoot, { initialPage: JSON.parse(data.textContent) }).mount(root);
