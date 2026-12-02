import { createApp } from 'vue';
import SettingsPage from './SettingsPage.vue';
import './settings.css';

const mount = document.getElementById('settings-app');
const data = document.getElementById('settings-data');

if (mount && data && window.GameActionRequest) {
    createApp(SettingsPage, { page: JSON.parse(data.textContent).page }).mount(mount);
}
