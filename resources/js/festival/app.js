import { createApp } from 'vue';
import FestivalPage from './FestivalPage.vue';
const root = document.getElementById('festival-app');
const data = document.getElementById('festival-data');
if (root && data && window.GameActionRequest) createApp(FestivalPage, JSON.parse(data.textContent)).mount(root);
