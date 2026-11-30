import { createApp } from 'vue';
import ShopPage from './ShopPage.vue';
import './shop.css';

const mountPoint = document.getElementById('shop-app');
if (mountPoint && window.shopPage) {
    createApp(ShopPage, { initialPage: window.shopPage, initialError: window.shopInitialError }).mount(mountPoint);
}
