import { createApp } from 'vue';
import HealingPage from './HealingPage.vue';
const root = document.getElementById('healing-app');
const data = document.getElementById('healing-data');
if (root && data) createApp(HealingPage, { page: JSON.parse(data.textContent) }).mount(root);
