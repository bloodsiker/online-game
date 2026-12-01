import { createApp } from 'vue';
import ToolWorkshopPage from './ToolWorkshopPage.vue';
import './tool-workshop.css';

const mount = document.getElementById('tool-workshop-app');
const data = document.getElementById('tool-workshop-data');

if (mount && data && window.GameActionRequest) {
    createApp(ToolWorkshopPage, JSON.parse(data.textContent)).mount(mount);
}
