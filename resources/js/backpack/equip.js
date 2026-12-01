import { createApp } from 'vue';
import EquipmentPage from './EquipmentPage.vue';
import './backpack.css';

const root = document.getElementById('equipment-app');
const data = document.getElementById('equipment-data');

if (root && data) createApp(EquipmentPage, { initialPage: JSON.parse(data.textContent) }).mount(root);
