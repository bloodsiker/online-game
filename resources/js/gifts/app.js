import { createApp } from 'vue';
import GiftsPage from './GiftsPage.vue';
const root = document.getElementById('gifts-app');
const data = document.getElementById('gifts-data');
if (root && data && window.GameActionRequest) createApp(GiftsPage, { initialPage: JSON.parse(data.textContent) }).mount(root);
