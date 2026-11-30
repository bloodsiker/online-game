import { createApp } from 'vue';
import ChestContents from './ChestContents.vue';
import Lockpicking from './Lockpicking.vue';

const root = document.getElementById('chest-app');
const data = document.getElementById('chest-page-data');

if (root && data) {
    const component = root.dataset.mode === 'lockpicking' ? Lockpicking : ChestContents;
    createApp(component, { initialPage: JSON.parse(data.textContent) }).mount(root);
}
