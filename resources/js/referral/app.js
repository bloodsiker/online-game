import { createApp } from 'vue';
import ReferralPage from './ReferralPage.vue';
const root = document.getElementById('referral-app');
const data = document.getElementById('referral-data');
if (root && data && window.GameActionRequest) createApp(ReferralPage, { initialPage: JSON.parse(data.textContent) }).mount(root);
