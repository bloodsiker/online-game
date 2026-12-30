<script setup>
import { computed, ref } from 'vue';
import { paymentRequest } from './paymentRequest.js';
import { t } from '../shop/display.js';

const { initialPage: page, currency } = defineProps({ initialPage: { type: Object, required: true }, currency: { type: String, default: 'usdt' } });
const tab = page.currencies?.[currency] ?? { fx: 1, symbol: '$', requestId: page.requestId };
const maximum = 30000;
const minimum = page.minimum;
// Цена бриллианта в центах USD, пересчитанная в валюту вкладки (копейки).
const rate = page.rateMinor * tab.fx;
const formId = `top-up-form-${currency}`;
const normalized = (amount) => Math.min(maximum, Math.max(minimum, amount));
const toNumber = (value) => Math.max(0, Number(String(value).replace(',', '.')) || 0);
const initial = normalized(Math.floor(toNumber(page.diamonds)));
const diamonds = ref(String(initial));
const dollars = ref((initial * rate / 100).toFixed(2));
const agreed = ref(false);
const busy = ref(false);
// Серверная ошибка (без JS) показывается на вкладке, с которой отправили форму.
const error = ref(currency === (page.errorCurrency || 'usdt') ? page.error : '');
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const atMinimum = computed(() => toNumber(diamonds.value) <= minimum);

function adjust(field, value, delta = 0, live = false) {
    const parsed = toNumber(value);
    const count = field === 'dollars' ? Math.ceil(Math.round(parsed * 100) / rate) : Math.floor(parsed);
    const quantity = live ? Math.min(maximum, Math.max(0, count + delta)) : normalized(count + delta);
    if (!live || field === 'dollars') diamonds.value = String(quantity);
    if (!live || field === 'diamonds') dollars.value = (quantity * rate / 100).toFixed(2);
    return quantity;
}

function edit(field, event) {
    const value = event.target.value;
    if (field === 'diamonds') diamonds.value = value;
    else dollars.value = value;
    adjust(field, value, 0, true);
}

function commit(field, event) {
    adjust(field, event.target.value);
    event.target.value = field === 'diamonds' ? diamonds.value : dollars.value;
}

async function submit(event) {
    if (busy.value || !agreed.value || !page.enabled || minimum > maximum) return;
    const body = new FormData(event.currentTarget);
    body.set('diamonds', String(adjust('diamonds', diamonds.value)));
    busy.value = true;
    error.value = '';
    const fallback = t('Не удалось создать ордер.');
    try {
        const result = await paymentRequest(page.action, body, fallback);
        const target = typeof result.nextUrl === 'string' && window.GameActionRequest.sameOriginUrl(result.nextUrl);
        if (!target) throw new Error(fallback);
        window.location.assign(target.href);
    } catch (failure) {
        error.value = failure.message || fallback;
        busy.value = false;
    }
}
</script>

<template>
    <div class="bank-bundles__item pack__custom">
        <div class="bank-bundles__item-head">
            <div class="bank-bundles__item-title"><span>Курс алмазов</span></div>
        </div>
        <div class="bank-bundles__item-body" style="color:#f7edaa;">
            <div class="bank-bundles__item-picture-wrapper">
                <div class="bank-bundles__item-picture"><img src="/main/images/data/bank_pack_picture/diamonds-3_200.png" alt=""></div>
            </div>
            <div class="bank-bundles__item-controls">
                <div class="bank-bundles__item-controls-type">
                    <img src="/main/images/bank/bundle/money-gold.png" alt="" style="width:22px">
                    <i class="bank-bundles__item-controls-arrow arrow-left" :class="{ 'payment-counter-disabled': atMinimum }" :aria-disabled="atMinimum" @mousedown="adjust('diamonds', diamonds, -1)"></i><input :id="`bank-bundle-x0-${currency}`" type="text" name="diamonds" :form="formId" inputmode="numeric" size="5" maxlength="5"
                        :value="diamonds" :aria-label="page.labels.diamonds" @input="edit('diamonds', $event)" @change="commit('diamonds', $event)" @focus="$event.target.select()"><i class="bank-bundles__item-controls-arrow arrow-right" @mousedown="adjust('diamonds', diamonds, 1)"></i>
                </div>
                <span class="bank-bundles__item-exchange"><img src="/img/icon/premium-exchange-arrow.gif" width="18" height="10" alt=""></span>
                <div class="bank-bundles__item-controls-type">
                    <span class="bank-bundles__item-controls-label" :data-title="tab.symbol">{{ tab.symbol }}</span>
                    <i class="bank-bundles__item-controls-arrow arrow-left" :class="{ 'payment-counter-disabled': atMinimum }" :aria-disabled="atMinimum" @mousedown="adjust('dollars', dollars, -1)"></i><input :id="`bank-bundle-x1-${currency}`" type="text" inputmode="decimal" size="9" maxlength="10"
                        :value="dollars" :aria-label="page.labels.amount" @input="edit('dollars', $event)" @change="commit('dollars', $event)" @focus="$event.target.select()"><i class="bank-bundles__item-controls-arrow arrow-right" @mousedown="adjust('dollars', dollars, 1)"></i>
                </div>
            </div>
            <div class="bank-bundles__item-bar">
                <form :id="formId" method="post" :action="page.action" @submit.prevent="submit">
                    <input type="hidden" name="_token" :value="csrf">
                    <input type="hidden" name="request_id" :value="tab.requestId">
                    <input type="hidden" name="currency" :value="currency">
                    <label style="position:relative;top:-7px;">
                        <input :id="`agree-checkbox-${currency}`" v-model="agreed" type="checkbox" name="agree" value="1" required style="position:relative;top:2px;"> <b style="color:#fffc00;">{{ page.labels.agree }}</b>
                    </label>
                    <div class="tooltip-container">
                        <button type="submit" class="bank-bundles__item-button topup-submit" :disabled="busy || !agreed || !page.enabled || minimum > maximum">
                            <span data-title="Купить" style="position:relative;top:-9px;">Купить</span>
                        </button>
                        <span class="tooltip-text" :style="{ visibility: agreed ? 'hidden' : undefined }">Сначала согласитесь с правилами</span>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <Teleport :to="`#payment-calculator-error-${currency}`"><p v-if="error" style="color:#fffc00" role="status">{{ error }}</p></Teleport>
</template>
