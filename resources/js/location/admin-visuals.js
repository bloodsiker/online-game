import { createApp } from 'vue';
import LocationVisualEditor from './LocationVisualEditor.vue';

const target = document.getElementById('location-visual-editor');
const data = document.getElementById('location-visual-data');
if (target && data) {
    createApp(LocationVisualEditor, { initial: JSON.parse(data.textContent) }).mount(target);
}
