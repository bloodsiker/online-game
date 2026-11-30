import { createApp } from 'vue';
import MapFrame from './MapFrame.vue';
import './map-frame.css';

const root = document.getElementById('map-frame-app');
const data = document.getElementById('map-frame-data');

if (root && data) createApp(MapFrame, { page: JSON.parse(data.textContent) }).mount(root);
