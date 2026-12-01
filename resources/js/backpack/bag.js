import { createApp } from 'vue';
import BackpackPage from './BackpackPage.vue';
import './backpack.css';

const root = document.getElementById('backpack-app');
const data = document.getElementById('backpack-data');

if (root && data) createApp(BackpackPage, { initialPage: JSON.parse(data.textContent) }).mount(root);
