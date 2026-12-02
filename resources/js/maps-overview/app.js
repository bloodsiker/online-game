import { createApp } from 'vue';
import MapsOverview from './MapsOverview.vue';
const root = document.getElementById('maps-overview-app');
const data = document.getElementById('maps-overview-data');
if (root && data) createApp(MapsOverview, { page: JSON.parse(data.textContent) }).mount(root);
