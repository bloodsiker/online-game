import { createApp } from 'vue';
import LocationScene from './LocationScene.vue';

const root = document.getElementById('location-scene');
const data = document.getElementById('location-scene-data');

if (root && data) {
    createApp(LocationScene, {
        initialScene: JSON.parse(data.textContent),
        arrivalUrl: root.dataset.arrivalUrl,
    }).mount(root);
}
