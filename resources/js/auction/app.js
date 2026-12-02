import { createApp } from 'vue';
import AuctionPage from './AuctionPage.vue';
import './auction.css';
const mount = document.getElementById('auction-app');
const data = document.getElementById('auction-data');
if (mount && data && window.GameActionRequest) createApp(AuctionPage, JSON.parse(data.textContent)).mount(mount);
