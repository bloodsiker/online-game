<script setup>
import { computed, ref, shallowRef } from 'vue';
import GameButton from '../shared/GameButton.vue';
import GameFrame from '../shared/GameFrame.vue';
import GameModal from '../shared/GameModal.vue';
import GameTabs from '../shared/GameTabs.vue';
import StockContent from '../stock/StockContent.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { money, t } from '../shop/display.js';

const props = defineProps({ initialPage: { type: Object, required: true }, initialMessage: String });
const fallback = t('Не удалось выполнить банковскую операцию.');
let submittedForm;
const { page, busy, stale, message, failed, notice, follow, mutate, refresh } = useGamePage(props.initialPage, {
    valid: (next) => ['bank', 'deposits', 'stock'].includes(next?.kind),
    applied(next) {
        document.title = next.title;
        if (next.kind !== 'stock') {
            window.parent.sendToFrame?.('character-frame', { money: next.money, diamond: next.diamond }, window.location.origin);
        }
    },
    result(data) {
        if (data.success === true) submittedForm?.reset();
    },
    fallback,
});
notice(props.initialMessage);

const lookupBusy = ref(false);
const confirmation = shallowRef(null);
const blocked = computed(() => busy.value || stale.value || lookupBusy.value || confirmation.value !== null);
const historyPages = computed(() => {
    const pagination = page.value.pagination;
    if (!pagination || pagination.last <= 1) return [];
    const entries = Object.entries(pagination.pages).map(([number, url]) => ({ number: Number(number), url }));
    if (entries[0]?.number !== 1) entries.unshift({ number: 1, url: pagination.firstUrl });
    if (entries.at(-1)?.number !== pagination.last) entries.push({ number: pagination.last, url: pagination.lastUrl });
    return entries;
});
const walletActions = [
    { key: 'deposit', title: 'Положить в банк', button: 'Положить' },
    { key: 'withdraw', title: 'Снять из банка', button: 'Снять' },
    { key: 'transfer_out', title: 'Перевод', button: 'Перевести' },
];
const termColumns = ['Название', 'Срок окончания', '% в день', 'Мин. сумма', 'Макс. сумма', 'Действие'];
const depositColumns = ['Название', 'Срок окончания', '% в день', 'Сумма вклада', 'Накопленные проценты', 'Действие'];
const logColumns = ['Дата', 'Сумма', 'Баланс счёта', 'Получатель', 'Действие'];

async function send(form, body, url) {
    if (busy.value || stale.value) return;
    submittedForm = form;
    try {
        await mutate(url, body);
    } finally {
        submittedForm = undefined;
    }
}

async function submit(event) {
    if (blocked.value) return;
    const source = page.value;
    const form = event.currentTarget;
    const body = new FormData(form);
    if (body.get('action') !== 'transfer_out') {
        await send(form, body, source.actionUrl);
        return;
    }

    const account = String(body.get('account')).trim();
    if (!account) {
        notice(t('Введите номер счёта.'), true);
        form.elements.account.focus();
        return;
    }
    body.set('account', account);
    const amount = BigInt(body.get('amount'));
    const commission = (amount + 99n) / 100n;
    if (amount + commission > BigInt(source.bankBalance)) {
        notice(t('Недостаточно средств на счёте.'), true);
        return;
    }
    const lookup = new URL(source.lookupUrl, window.location.href);
    lookup.searchParams.set('account', account);
    lookupBusy.value = true;
    notice('');
    try {
        const response = await fetch(lookup, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store',
            redirect: 'error',
        });
        const data = await response.json().catch(() => null);
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        if (!response.ok || typeof data?.name !== 'string') throw new Error(data?.error || data?.message || fallback);
        if (page.value !== source || busy.value) return;
        confirmation.value = {
            form, body, source, recipient: data.name, account, amount, commission,
        };
    } catch (error) {
        if (page.value === source) notice(error.message || fallback, true);
    } finally {
        lookupBusy.value = false;
    }
}

function claim(event, deposit) {
    if (blocked.value) return;
    const form = event.currentTarget;
    const body = new FormData(form);
    if (deposit.isMatured) {
        send(form, body, page.value.actionUrl);
        return;
    }
    confirmation.value = { form, body, source: page.value };
}

function confirm() {
    const operation = confirmation.value;
    confirmation.value = null;
    if (operation?.source === page.value) send(operation.form, operation.body, operation.source.actionUrl);
}
</script>

<template>
    <div class="bank-page" :aria-busy="busy || lookupBusy">
        <GameFrame>
            <template #header>
                <GameTabs :tabs="page.tabs" :active="page.kind" :exit="page.exit" @follow="follow" />
            </template>

            <div class="bank-content">
                <p v-if="message" class="bank-message" :class="{ 'bank-message--error': failed }" role="status">{{ message }}</p>
                <GameButton v-if="stale && !busy" :label="t('Обновить')" small @press="refresh" />

                <StockContent v-if="page.kind === 'stock'" :stock="page.stock" />
                <table v-else class="coll w100 brd2-all bank-summary">
                    <tbody><tr class="bg_l">
                        <td v-if="page.kind === 'bank'"><b>{{ t('Счёт №') }}:</b> <strong class="bank-account">{{ page.account }}</strong></td>
                        <td :class="{ 'bank-center': page.kind === 'bank' }">
                            <b>{{ t(page.kind === 'bank' ? 'Кошелёк' : 'У Вас') }}:</b>
                            <strong class="redd bank-currency"><img src="/img/icon/m_game.gif" :alt="t('Монеты')"> {{ money(page.money) }}</strong>
                            <strong class="redd bank-currency"><img src="/img/icon/m_dmd.gif" :alt="t('Бриллианты')"> {{ money(page.diamond) }}</strong>
                        </td>
                        <td v-if="page.kind === 'bank'" class="bank-right">
                            <b>{{ t('На счёте в банке') }}:</b>
                            <strong class="redd bank-currency"><img src="/img/icon/m_game.gif" :alt="t('Монеты')"> {{ money(page.bankBalance) }}</strong>
                        </td>
                    </tr></tbody>
                </table>

                <template v-if="page.kind === 'bank'">
                    <div class="bank-actions bg_l brd2-all">
                        <form v-for="action in walletActions" :key="action.key" method="post" :action="page.actionUrl"
                              :aria-labelledby="`bank-${action.key}-title`" @submit.prevent="submit">
                            <b :id="`bank-${action.key}-title`">{{ t(action.title) }}</b>
                            <small v-if="action.key === 'transfer_out'"> ({{ t('комиссия 1%') }})</small>
                            <div class="bank-fields">
                                <input type="hidden" name="action" :value="action.key">
                                <input v-if="action.key === 'transfer_out'" type="text" name="account" maxlength="12"
                                       required autocomplete="off" :aria-label="t('№ счёта')" :placeholder="t('№ счёта')">
                                <input type="text" inputmode="numeric" name="amount" required pattern="[0-9]*[1-9][0-9]*"
                                       maxlength="19" :aria-label="t('Сумма')" :placeholder="t('Сумма')">
                                <GameButton :label="action.button" type="submit" :disabled="blocked" />
                            </div>
                        </form>
                    </div>

                    <table class="coll w100 brd2-all bank-table">
                        <thead><tr class="bg_l"><th v-for="column in logColumns" :key="column" scope="col">{{ t(column) }}</th></tr></thead>
                        <tbody>
                            <tr v-for="(log, index) in page.logs" :key="index">
                                <td>{{ log.createdAt }}</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(log.amount) }}</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(log.balanceAfter) }}</td>
                                <td>{{ log.relatedUserName }}</td>
                                <td :class="`bank-log-${log.actionValue}`">{{ t(log.actionLabel) }}</td>
                            </tr>
                            <tr v-if="!page.logs.length"><td colspan="5">{{ t('История операций пуста') }}</td></tr>
                        </tbody>
                    </table>
                    <nav v-if="historyPages.length" class="bank-pagination" :aria-label="t('Страницы')">
                        <b>{{ t('Страницы') }}:</b>
                        <template v-for="(entry, index) in historyPages" :key="entry.number">
                            <span v-if="index && entry.number > historyPages[index - 1].number + 1">…</span>
                            <a :href="entry.url" :aria-current="entry.number === page.pagination.current ? 'page' : undefined"
                               @click="follow($event, entry.url)">{{ entry.number }}</a>
                        </template>
                    </nav>
                </template>

                <template v-else-if="page.kind === 'deposits'">
                    <p>{{ t('Владелец банка готов занять у Вас средства на длительный срок под выгодный процент. Проценты начисляются за каждый день, но к вкладу не прибавляются до его окончания. Если Вы заберёте свой вклад до окончания оговорённого срока, то не получите проценты. Пополнять вклады нельзя.') }}</p>
                    <p><b>{{ t('Доступные вклады:') }}</b></p>
                    <table class="coll w100 brd2-all bank-table">
                        <thead><tr class="bg_l"><th v-for="column in termColumns" :key="column" scope="col">{{ t(column) }}</th></tr></thead>
                        <tbody>
                            <tr v-for="term in page.terms" :key="term.days">
                                <td><b>{{ t(term.label) }}</b></td>
                                <td>{{ term.maturesAt }}</td>
                                <td>{{ term.percent }}%</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(term.min) }}</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(term.max) }}</td>
                                <td>
                                    <b v-if="term.hasDeposit" class="redd">{{ t('У вас уже есть такой депозит!') }}</b>
                                    <form v-else method="post" :action="page.actionUrl" :aria-label="t(term.label)" @submit.prevent="submit">
                                        <input type="hidden" name="action" value="open">
                                        <input type="hidden" name="term" :value="term.days">
                                        <GameButton label="Сделать депозит" type="submit" small :disabled="blocked" />
                                        <img src="/img/icon/m_game.gif" alt="">
                                        <input class="bank-deposit-amount" type="number" name="amount" inputmode="numeric" required
                                               :min="term.min" :max="term.max" :aria-label="t('Сумма вклада')">
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p><b>{{ t('Ваши вклады:') }}</b></p>
                    <table class="coll w100 brd2-all bank-table">
                        <thead><tr class="bg_l"><th v-for="column in depositColumns" :key="column" scope="col">{{ t(column) }}</th></tr></thead>
                        <tbody>
                            <tr v-for="deposit in page.openDeposits" :key="deposit.id">
                                <td>{{ t(deposit.label) }}</td>
                                <td>{{ deposit.maturesAt }}</td>
                                <td>{{ deposit.percent }}%</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(deposit.amount) }}</td>
                                <td><img src="/img/icon/m_game.gif" alt=""> {{ money(deposit.accruedInterest) }}</td>
                                <td>
                                    <form method="post" :action="page.actionUrl" @submit.prevent="claim($event, deposit)">
                                        <input type="hidden" name="action" value="claim">
                                        <input type="hidden" name="deposit_id" :value="deposit.id">
                                        <GameButton :label="deposit.isMatured ? 'Забрать вклад' : 'Отменить депозит'"
                                                    type="submit" small :disabled="blocked" />
                                    </form>
                                </td>
                            </tr>
                            <tr v-if="!page.openDeposits.length"><td colspan="6">{{ t('У вас нет активных вкладов') }}</td></tr>
                        </tbody>
                    </table>
                </template>
            </div>
        </GameFrame>

        <GameModal v-if="confirmation" :title="t(confirmation.recipient ? 'Подтверждение перевода' : 'Отмена депозита')"
                   @close="confirmation = null">
            <template v-if="confirmation.recipient">
                <div>{{ t('Получатель') }}: <b>{{ confirmation.recipient }}</b></div>
                <div>{{ t('Счёт') }}: <b>{{ confirmation.account }}</b></div>
                <div>{{ t('Получит') }}: <b>{{ money(confirmation.amount) }}</b></div>
                <div>{{ t('Комиссия (1%)') }}: <b>{{ money(confirmation.commission) }}</b></div>
                <div>{{ t('Спишется с вас') }}: <b>{{ money(confirmation.amount + confirmation.commission) }}</b></div>
            </template>
            <template v-else>{{ t('Возвращается только сумма вклада без накопленных процентов!') }}</template>
            <div class="bank-confirm-actions">
                <GameButton :label="confirmation.recipient ? 'Перевести' : 'Отменить депозит'" small @press="confirm" />
                <GameButton label="Назад" small @press="confirmation = null" />
            </div>
        </GameModal>
    </div>
</template>

<style>
.bank-page { font: 12px Tahoma, Geneva, sans-serif; }
.bank-content { padding: 10px 6px; }
.bank-summary td { padding: 4px 10px; }
.bank-center { text-align: center; }
.bank-right { text-align: right; }
.bank-account { font: bold 13px monospace; letter-spacing: 1px; color: #461c0b; }
.bank-summary img, .bank-table img { width: 11px; height: 11px; vertical-align: middle; }
.bank-currency { margin-inline-start: 6px; white-space: nowrap; }
.bank-actions { display: flex; flex-wrap: wrap; margin-block: 12px; }
.bank-actions form { flex: 1 1 210px; padding: 8px 10px; text-align: center; }
.bank-actions form + form { border-inline-start: 1px solid #db9f73; }
.bank-fields { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 4px; margin-top: 8px; }
.bank-fields input:not([type="submit"]), .bank-deposit-amount { width: 90px; border: 1px solid #b08060; padding: 2px 4px; background: #ffe7c5; }
.bank-deposit-amount { width: 70px; text-align: center; }
.bank-table th, .bank-table td { border: 1px solid #db9f73; padding: 3px 6px; text-align: center; }
.bank-table form { white-space: nowrap; }
.bank-table form img { margin-inline: 4px; }
.bank-log-deposit { color: #2a7a2a; font-weight: bold; }
.bank-log-withdraw { color: #a02020; font-weight: bold; }
.bank-log-transfer_out { color: #a05000; font-weight: bold; }
.bank-log-transfer_in { color: #005a8e; font-weight: bold; }
.bank-pagination { display: flex; align-items: center; gap: 2px; margin-top: 6px; color: #8d2616; }
.bank-pagination a { display: grid; place-items: center; min-width: 17px; height: 17px; color: #a02020; font-size: 9px; font-weight: bold; background: url('/img/bg/pg-inact.gif') no-repeat center; }
.bank-pagination a[aria-current="page"] { color: #fff3d2; background-image: url('/img/bg/pg-act.gif'); }
.bank-message { margin: 0 0 8px; padding: 4px 8px; background: #fff3cc; border: 1px solid #db9f73; color: #461c0b; }
.bank-message--error { color: #982323; }
.bank-confirm-actions { display: flex; justify-content: center; gap: 8px; margin-top: 12px; }
.bank-page :is(a, input, button):focus-visible { outline: 2px solid #8a360d; outline-offset: 2px; }
</style>
