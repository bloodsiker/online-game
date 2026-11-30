import { createApp } from 'vue';
import HotbarSlots from './HotbarSlots.vue';

const mountPoint = document.getElementById('hotbar-slots-app');
const page = window.hotbarSlotsPage;

if (mountPoint && page) createApp(HotbarSlots, { page }).mount(mountPoint);
