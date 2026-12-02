import { createApp } from 'vue';
import MageTrainer from './MageTrainer.vue';
const root = document.getElementById('mage-trainer-app');
const data = document.getElementById('mage-trainer-data');
if (root && data && window.GameActionRequest) createApp(MageTrainer, { initialPage: JSON.parse(data.textContent) }).mount(root);
