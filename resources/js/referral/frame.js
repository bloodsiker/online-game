import { createApp } from 'vue';
import ReferralFrame from './ReferralFrame.vue';
const root = document.getElementById('referral-app');
const data = document.getElementById('referral-data');
if (root && data && window.GameActionRequest) createApp(ReferralFrame, { initialPage: JSON.parse(data.textContent) }).mount(root);
