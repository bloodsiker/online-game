import { createApp } from 'vue';
import FriendsPage from './FriendsPage.vue';
const root = document.getElementById('friends-app');
const data = document.getElementById('friends-data');
if (root && data && window.GameActionRequest) createApp(FriendsPage, JSON.parse(data.textContent)).mount(root);
