<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import PremiumFrame from './PremiumFrame.vue';
import { paymentRequest } from './paymentRequest.js';

const { initialPage: order } = defineProps({ initialPage: { type: Object, required: true } });
const labels = order.labels;
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const status = ref(order.status);
const statusLabel = ref(order.statusLabel);
const pending = ref(order.pending);
const credited = ref(order.credited);
const note = ref(order.note);
const error = ref(order.error);
const busy = ref(false);
const cancelling = ref(false);
const canChange = computed(() => status.value === 'pending' && !pending.value);
// Провайдер закрепляется первым нажатием «Оплатить» — остальные кнопки больше не показываем.
const lockedMethod = ref(order.lockedMethod || null);
const providers = computed(() => order.providers.filter((provider) => !lockedMethod.value || provider.method === lockedMethod.value));
function choose(method) {
    lockedMethod.value ??= method;
    schedule(2000);
}
let timer;
let mounted = false;

function apply(data) {
    if (!data?.status) throw new Error(labels.status_error);
    status.value = data.status;
    statusLabel.value = data.status_label;
    pending.value = data.checkout_pending;
    credited.value = Boolean(data.credited_at);
    note.value = data.note || '';
    if (data.locked_method) lockedMethod.value = data.locked_method;
    if (credited.value) window.parent.sendToFrame?.('character-frame', { money: data.money, diamond: data.diamond }, window.location.origin);
}

function schedule(delay = 10000) {
    window.clearTimeout(timer);
    if (mounted && status.value === 'pending') timer = window.setTimeout(check, delay);
}

async function check() {
    if (busy.value || cancelling.value) return;
    busy.value = true;
    try {
        const response = await fetch(order.statusUrl, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
        if (response.status === 401) {
            window.top.location.assign(order.loginUrl);
            return;
        }
        if (!response.ok) throw new Error(labels.status_error);
        apply(await response.json());
        error.value = '';
    } catch {
        error.value = labels.status_error;
    } finally {
        busy.value = false;
        schedule();
    }
}

async function cancel(event) {
    if (!canChange.value || cancelling.value || busy.value) return;
    cancelling.value = true;
    window.clearTimeout(timer);
    try {
        apply(await paymentRequest(order.cancelUrl, new FormData(event.currentTarget), labels.status_error));
        error.value = '';
    } catch (failure) {
        error.value = failure.message || labels.status_error;
    } finally {
        cancelling.value = false;
        schedule();
    }
}

onMounted(() => { mounted = true; check(); });
onBeforeUnmount(() => { mounted = false; window.clearTimeout(timer); });
</script>

<template>
    <PremiumFrame :title="order.title">
        <div class="payment-receipt" data-payment-order>
            <dl>
                <dt>{{ labels.number }}</dt><dd>{{ order.number }}</dd>
                <dt>{{ labels.created }}</dt><dd>{{ order.created }}</dd>
                <dt>{{ labels.amount }}</dt><dd><b>{{ order.amount }}</b></dd>
                <template v-if="order.cardCharge"><dt>{{ labels.card_amount }}</dt><dd><b>{{ order.cardCharge }}</b></dd></template>
                <template v-if="order.rubCharge"><dt>{{ labels.rub_amount }}</dt><dd><b>{{ order.rubCharge }}</b></dd></template>
                <dt>{{ labels.diamonds }}</dt><dd><img src="/img/icon/m_dmd.gif" width="11" height="11" alt=""> <b>{{ order.diamonds }}</b></dd>
                <dt>{{ labels.state }}</dt><dd><b data-order-status>{{ statusLabel }}</b></dd>
            </dl>
            <p data-order-pending :hidden="status !== 'pending'">{{ order.isOnline ? labels.online_notice : labels.manual_notice }}</p>
            <p data-checkout-pending :hidden="!pending">{{ labels.checkout_pending }}</p>
            <p class="payment-success" data-order-paid :hidden="!credited">{{ labels.credited }}</p>
            <p data-order-note>{{ note }}</p>
            <p class="premium-error" data-order-error role="status">{{ error }}</p>
            <div class="payment-actions">
                <form v-for="provider in providers" :key="provider.method" method="post" :action="order.payUrl" target="_blank" data-order-pay :hidden="!canChange" @submit="choose(provider.method)">
                    <input type="hidden" name="_token" :value="csrf">
                    <input type="hidden" name="method" :value="provider.method">
                    <span class="butt1 pointer"><span><button class="butt1" type="submit">{{ provider.label }}</button></span></span>
                </form>
                <span class="butt1 pointer"><span><button class="butt1" type="button" data-order-check :disabled="busy || cancelling" @click="check">{{ labels.check }}</button></span></span>
                <form method="post" :action="order.cancelUrl" data-order-cancel :hidden="!canChange" @submit.prevent="cancel">
                    <input type="hidden" name="_token" :value="csrf">
                    <span class="butt1 pointer"><span><button class="butt1" type="submit" :disabled="busy || cancelling">{{ labels.cancel }}</button></span></span>
                </form>
                <a :href="order.backUrl">{{ labels.back }}</a>
            </div>
        </div>
    </PremiumFrame>
</template>
