import { createApp } from 'vue';
import HolidayGiftPage from './HolidayGiftPage.vue';

const root = document.getElementById('holiday-gifts-app');
const data = document.getElementById('holiday-gifts-data');

if (root && data && window.GameActionRequest) {
    createApp(HolidayGiftPage, { page: JSON.parse(data.textContent) }).mount(root);
}
