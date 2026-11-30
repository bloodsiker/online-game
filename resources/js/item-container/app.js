import { createApp } from 'vue';
import ItemContainer from './ItemContainer.vue';

const mountPoint = document.getElementById('item-container-app');
const page = window.itemContainerPage;

if (mountPoint && page && window.GameActionRequest) {
    createApp(ItemContainer, { page }).mount(mountPoint);
    mountPoint.closest('main').querySelectorAll('[data-item-container-fallback]').forEach(element => element.remove());
}
