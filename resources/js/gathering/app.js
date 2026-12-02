import '../app.js';
import { createApp } from 'vue';
import GatheringPage from './GatheringPage.vue';
const root = document.getElementById('gathering-app');
const data = document.getElementById('gathering-data');
if (root && data && window.GameActionRequest) createApp(GatheringPage, { page: JSON.parse(data.textContent) }).mount(root);
