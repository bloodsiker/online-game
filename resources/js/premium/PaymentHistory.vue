<script setup>
import PremiumFrame from './PremiumFrame.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';

const { initialPage: data } = defineProps({ initialPage: { type: Object, required: true } });
const labels = data.labels;
const { page, busy, message, follow } = useGamePage({ orders: data.orders }, {
    valid: (next) => next?.orders === null || Array.isArray(next?.orders?.rows),
    fallback: t('Не удалось загрузить ордера.'),
});

function followPage(event) {
    const link = event.target.closest('a[href]');
    if (link) follow(event, link.href);
}
function open(url) {
    window.location.assign(url);
}
</script>

<template>
    <PremiumFrame v-if="page.orders" :title="labels.my_orders" :aria-busy="busy">
        <table class="coll w100 p10h p4v brd2" border="0" cellspacing="0" cellpadding="0">
            <thead><tr><th>{{ labels.order }}</th><th>{{ labels.created }}</th><th>{{ labels.amount }}</th><th>{{ labels.diamonds }}</th><th>{{ labels.state }}</th><th></th></tr></thead>
            <tbody>
                <tr v-for="order in page.orders.rows" :key="order.id">
                    <td><a :href="order.url">#{{ order.id }}</a></td>
                    <td>{{ order.created }}</td><td>{{ order.amount }}</td><td>{{ order.diamonds }}</td><td>{{ order.status }}</td>
                    <td align="center"><span class="butt1 pointer"><span><button class="butt1" type="button" @click="open(order.url)">{{ order.button }}</button></span></span></td>
                </tr>
                <tr v-if="!page.orders.rows.length"><td colspan="6" align="center">{{ labels.empty }}</td></tr>
            </tbody>
        </table>
        <!-- Keep the existing Laravel pagination template and its styling. -->
        <div v-if="page.orders.pagination" style="display:contents" v-html="page.orders.pagination" @click="followPage"></div>
        <p v-if="message" class="premium-error" role="status">{{ message }}</p>
    </PremiumFrame>
</template>
