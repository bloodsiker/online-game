import { createApp } from 'vue';
import PlayerTradePage from './PlayerTradePage.vue';
import './player-trade.css';
const root = document.getElementById('player-trade-app');
const data = document.getElementById('player-trade-data');
if (root && data && window.GameActionRequest) createApp(PlayerTradePage, JSON.parse(data.textContent)).mount(root);
