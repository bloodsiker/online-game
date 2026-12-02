import { createApp } from 'vue';
import TopupCalculator from './TopupCalculator.vue';
import PaymentHistory from './PaymentHistory.vue';

const data = document.getElementById('payment-topup-data');
if (data && window.GameActionRequest) {
    const initialPage = JSON.parse(data.textContent);
    createApp(TopupCalculator, { initialPage }).mount('#payment-calculator');
    createApp(PaymentHistory, { initialPage }).mount('#payment-history');
}
