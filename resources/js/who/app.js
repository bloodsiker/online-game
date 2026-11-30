import { createApp } from 'vue';
import WhoFrame from './WhoFrame.vue';

const root = document.getElementById('who-app');
const data = document.getElementById('who-data');

if (root && data) createApp(WhoFrame, { page: JSON.parse(data.textContent) }).mount(root);
