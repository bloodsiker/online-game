import { createApp } from 'vue';
import MagicSkills from './MagicSkills.vue';
import './magic-skills.css';

const root = document.getElementById('magic-skills-app');
const data = document.getElementById('magic-skills-data');
if (root && data) createApp(MagicSkills, { page: JSON.parse(data.textContent) }).mount(root);
