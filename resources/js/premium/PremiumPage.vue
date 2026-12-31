<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { everySecond } from '../shared/timers.js';
import PremiumFrame from './PremiumFrame.vue';
import PremiumInnerFrame from './PremiumInnerFrame.vue';
import { paymentRequest } from './paymentRequest.js';
import { money, t } from '../shop/display.js';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = shallowRef(props.initialPage);
const labels = props.initialPage.labels;
const selected = ref(page.value.selected);
const amount = ref(page.value.amount);
const requestId = ref(page.value.requestId);
const busy = ref(false);
const notice = ref(page.value.message);
const error = ref(page.value.error);
const benefits = ref(null);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const fallback = t('Не удалось выполнить обмен.');
const preview = computed(() => money(Math.max(0, Math.floor((Number(amount.value) || 0) * page.value.rate))));
const milestones = computed(() => Array.from({ length: 6 }, (_, number) => ({
    number,
    level: page.value.levels.find((level) => level.number === number),
})));
const now = ref(page.value.serverNow);
const timerWords = [['день', 'дня', 'дней'], ['час', 'часа', 'часов'], ['минута', 'минуты', 'минут']];
let anchor = performance.now();
let timer;
let retryAfter = 0;

const expiresAt = computed(() => page.value.expires ? Date.parse(page.value.expires) / 1000 : null);
const countdown = computed(() => {
    const left = Math.max(0, Math.ceil((expiresAt.value ?? 0) - now.value));
    const values = [Math.floor(left / 86400), Math.floor(left % 86400 / 3600), Math.floor(left % 3600 / 60)];
    const parts = [];
    values.forEach((count, index) => {
        const lastTwo = count % 100;
        const last = count % 10;
        const form = lastTwo >= 11 && lastTwo <= 14 ? 2 : last === 1 ? 0 : last >= 2 && last <= 4 ? 1 : 2;
        if (count || parts.length) parts.push(count + ' ' + t(timerWords[index][form]));
    });
    parts.push((left % 60) + ' ' + t('сек.'));
    return parts.join(' ');
});

function selectLevel(event, level, scroll = false) {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    selected.value = level.number;
    window.history.replaceState(null, '', level.url);
    if (scroll) {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        benefits.value?.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
    }
}

async function refresh() {
    const response = await fetch(window.location.href, { headers: { Accept: 'application/json' }, cache: 'no-store', redirect: 'error' });
    const data = await response.json().catch(() => null);
    if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
    if (!response.ok || data?.kind !== 'premium') throw new Error(data?.message || fallback);
    page.value = data;
    anchor = performance.now();
    now.value = data.serverNow;
    window.parent.sendToFrame?.('character-frame', { money: data.money, diamond: data.diamond }, window.location.origin);
}

async function exchange(event) {
    if (busy.value) return;
    const body = new FormData(event.currentTarget);
    busy.value = true;
    notice.value = '';
    error.value = '';
    try {
        const result = await paymentRequest(page.value.action, body, fallback);
        if (!result.success) throw new Error(result.message || fallback);
        notice.value = result.message;
        await refresh();
        requestId.value = page.value.requestId;
        amount.value = '1';
    } catch (failure) {
        // Keep the original request ID if the result could not be confirmed.
        error.value = failure.message || fallback;
    } finally {
        busy.value = false;
    }
}

async function tick() {
    now.value = page.value.serverNow + (performance.now() - anchor) / 1000;
    if (!expiresAt.value || now.value < expiresAt.value || busy.value || performance.now() < retryAfter) return;
    busy.value = true;
    retryAfter = performance.now() + 10000;
    try { await refresh(); }
    catch (failure) { error.value = failure.message || fallback; }
    finally { busy.value = false; }
}
onMounted(() => {
    if (notice.value) window.parent.sendToFrame?.('character-frame', { money: page.value.money, diamond: page.value.diamond }, window.location.origin);
    timer = everySecond(tick);
});
onBeforeUnmount(() => timer?.());
</script>

<template>
    <PremiumFrame :title="labels.title">
        <table class="coll w100 p10h p2v brd2-all premium-balance" border="0" cellspacing="0" cellpadding="0">
            <tbody><tr class="bg_l">
                <td align="left" nowrap><b>{{ labels.balance }}</b>&nbsp;&nbsp;&nbsp;
                    <b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt=""> {{ page.moneyLabel }}</b>
                    &nbsp;&nbsp;&nbsp;<b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle" alt=""> {{ page.diamondLabel }}</b>
                </td>
            </tr></tbody>
        </table>
        <div class="premium-status">
            <div class="premium-status__identity">
                <span class="premium-crown" :class="'level-' + page.currentLevel" aria-hidden="true"></span>
                <div><b class="premium-status__title">{{ page.currentLabel }}</b>
                    <div class="premium-status__date"><template v-if="page.expires">{{ labels.until }} <time :datetime="page.expires">{{ page.expireLabel }}</time></template><template v-else>{{ labels.inactive }}</template></div>
                </div>
            </div>
            <div v-if="page.expires" class="premium-status__countdown"><span>{{ labels.remaining }}</span><b :data-premium-expires="page.expires">{{ countdown }}</b></div>
        </div>

        <div class="premium-track-wrap">
            <div class="premium-track">
                <div class="premium-track__fill" :style="{ width: page.percent + '%' }"></div>
                <b class="premium-track__text">{{ page.progressLabel }}</b>
                <div v-for="{ number, level } in milestones" :key="number" class="premium-milestone" :style="{ left: number * 20 + '%' }">
                    <a v-if="level" class="premium-milestone__link" :href="level.url + '#premium-benefits'" :data-premium-goto="number"
                       :title="level.name" @click="selectLevel($event, level, true)"><span class="premium-crown" :class="'level-' + number"></span></a>
                    <span v-else class="premium-crown" :class="'level-' + number"></span>
                    <span v-if="number" class="premium-milestone__cost"><img src="/img/icon/m_dmd.gif" width="11" height="11" alt=""> {{ level?.threshold ?? '—' }}</span>
                </div>
            </div>
        </div>

        <div class="premium-intro">
            <div><ul><li>{{ labels.rule_start }}</li><li>{{ labels.rule_accumulate }}</li><li>{{ labels.rule_expire }}</li><li>{{ labels.rule_bonuses }}</li></ul></div>
            <div class="premium-exchange">
                <PremiumFrame :title="labels.exchange">
                    <div class="premium-wallet"><b>{{ labels.balance }}</b> <img src="/img/icon/m_dmd.gif" width="11" height="11" alt=""> {{ page.diamondLabel }}</div>
                    <p v-if="notice" class="premium-notice" role="status">{{ notice }}</p>
                    <p v-if="error" class="premium-error" role="status">{{ error }}</p>
                    <template v-if="page.configured">
                        <p>{{ page.rateLabel }}</p>
                        <form method="post" :action="page.action" @submit.prevent="exchange">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="hidden" name="request_id" :value="requestId">
                            <label><img src="/img/icon/m_dmd.gif" width="11" height="11" alt=""> × <input v-model="amount" class="brd dbgl" name="amount" type="number" step="1" min="1" max="9999999" required data-exchange-amount :aria-label="labels.diamonds"></label>
                            <span><img src="/img/icon/premium-exchange-arrow.gif" width="18" height="10" alt=""> <b data-exchange-preview :data-rate="page.rate">{{ preview }}</b> <img src="/img/icon/m_game.gif" width="11" height="11" alt=""></span>
                            <span class="butt1 pointer"><span><button class="butt1" type="submit" :disabled="busy">{{ labels.exchange_action }}</button></span></span>
                        </form>
                    </template>
                    <p v-else>{{ labels.not_configured }}</p>
                </PremiumFrame>
            </div>
        </div>
    </PremiumFrame>
    <PremiumFrame :title="labels.benefits">
        <div id="premium-benefits" ref="benefits" class="premium-benefits-layout">
            <nav class="premium-level-nav" :aria-label="labels.benefits">
                <a v-for="level in page.levels" :key="level.number" :href="level.url" :data-premium-level="level.number"
                   :aria-current="selected === level.number ? 'page' : undefined" @click="selectLevel($event, level)">
                    <span class="premium-crown" :class="'level-' + level.number"></span><b>{{ level.name }}</b>
                </a>
            </nav>
            <div class="premium-benefits-panel">
                <PremiumInnerFrame>
                    <div v-for="level in page.levels" :key="level.number" :data-premium-level-panel="level.number" :hidden="selected !== level.number">
                        <div class="premium-benefits-grid">
                            <div v-for="bonus in level.bonuses" :key="bonus.key" class="premium-benefit">
                                <span class="premium-crown" :class="'level-' + level.number"></span>
                                <div><b>{{ bonus.title }}</b><p class="premium-benefit__description">{{ bonus.description }}</p><p>{{ bonus.value }}</p></div>
                            </div>
                        </div>
                    </div>
                    <p class="premium-bonus-note">{{ labels.extra_note }}</p>
                </PremiumInnerFrame>
            </div>
        </div>
    </PremiumFrame>
</template>
