import { createApp } from 'vue';
import FightsPage from './FightsPage.vue';
import './fights.css';

const root = document.getElementById('fights-app');
const data = document.getElementById('fights-data');

if (root && data) createApp(FightsPage, { initialPage: JSON.parse(data.textContent) }).mount(root);
