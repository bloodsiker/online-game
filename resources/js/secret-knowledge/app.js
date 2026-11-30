import { createApp } from 'vue';
import KnowledgePage from './KnowledgePage.vue';

const root = document.getElementById('secret-knowledge-app');
const data = document.getElementById('secret-knowledge-data');

if (root && data) createApp(KnowledgePage, { page: JSON.parse(data.textContent) }).mount(root);
