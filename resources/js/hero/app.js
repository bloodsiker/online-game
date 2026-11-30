import { createApp } from 'vue';
import HeroFrame from './HeroFrame.vue';
import './hero-frame.css';

const root = document.getElementById('hero-app');
const data = document.getElementById('hero-data');

if (root && data) createApp(HeroFrame, { hero: JSON.parse(data.textContent) }).mount(root);
