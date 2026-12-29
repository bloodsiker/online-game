import { createApp } from 'vue';
import TopupCalculator from './TopupCalculator.vue';
import PaymentHistory from './PaymentHistory.vue';

const data = document.getElementById('payment-topup-data');
if (data && window.GameActionRequest) {
    const initialPage = JSON.parse(data.textContent);
    // Калькулятор на каждой вкладке (USDT / UAH / RUB) — своя валюта и свой ордер.
    document.querySelectorAll('.payment-calculator[data-currency]').forEach((element) => {
        createApp(TopupCalculator, { initialPage, currency: element.dataset.currency }).mount(element);
    });
    createApp(PaymentHistory, { initialPage }).mount('#payment-history');
}
