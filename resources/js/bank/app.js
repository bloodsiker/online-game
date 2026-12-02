import { createApp } from 'vue';
import BankPage from './BankPage.vue';

const mount = document.getElementById('bank-app');
const data = document.getElementById('bank-data');

if (mount && data && window.GameActionRequest) {
    createApp(BankPage, JSON.parse(data.textContent)).mount(mount);
}
