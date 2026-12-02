import { createApp } from 'vue';
import WarehousePage from './WarehousePage.vue';
import './warehouse.css';

const mount = document.getElementById('warehouse-app');
const data = document.getElementById('warehouse-data');
if (mount && data && window.GameActionRequest) createApp(WarehousePage, JSON.parse(data.textContent)).mount(mount);
