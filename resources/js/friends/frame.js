import { createApp } from 'vue';
import FriendsFrame from './FriendsFrame.vue';
const root = document.getElementById('friends-frame-app');
const data = document.getElementById('friends-frame-data');
if (root && data && window.GameActionRequest) createApp(FriendsFrame, { initialPage: JSON.parse(data.textContent) }).mount(root);
