import { createApp } from 'vue';
import ComboCube from './ComboCube.vue';
import './combo-cube.css';

createApp(ComboCube, { page: window.comboCubePage }).mount('#combo-cube');
