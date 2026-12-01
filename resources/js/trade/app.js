import { createApp } from 'vue';
import TradePage from './TradePage.vue';

const mountPoint = document.getElementById('trade-app');

if (mountPoint && window.tradePage && window.GameActionRequest) {
    createApp(TradePage, {
        initialPage: window.tradePage,
        initialNotice: window.tradeInitialNotice,
        tabAssets: mountPoint.dataset.tabAssets,
    }).mount(mountPoint);
}
