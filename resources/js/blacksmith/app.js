import { createApp } from 'vue';
import BlacksmithPage from './BlacksmithPage.vue';
import './blacksmith.css';
const root = document.getElementById('blacksmith-app');
const data = document.getElementById('blacksmith-data');
if (root && data && window.GameActionRequest) createApp(BlacksmithPage, JSON.parse(data.textContent)).mount(root);
