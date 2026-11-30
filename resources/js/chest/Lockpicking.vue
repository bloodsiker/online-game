<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { chestRequest, updateChestBalance } from './chest-request';

const props = defineProps({
    initialPage: { type: Object, required: true },
});

const page = props.initialPage;
const t = window.gameTranslate;
const blank = '/img/bg/blank.gif';
const moneyFormat = new Intl.NumberFormat(document.documentElement.lang);
const frame = ref(null);
const lockpicks = shallowRef(page.lockpicks);
const selectedId = ref(page.selectedLockpickId);
const attempt = shallowRef(page.attempt);
const pending = ref(false);
const percent = ref(0);
const result = shallowRef(null);
const message = ref('');
const rivals = ref(page.competitors > 0
    ? t('Сундук уже пытается открыть :count игрок(а). Вы всё равно можете начать взлом.', { count: page.competitors })
    : '');
const manualCompletion = ref(false);
const selected = computed(() => lockpicks.value.find(pick => pick.shareItemId === selectedId.value));
const difficulty = computed(() => selected.value?.difficulty ?? page.difficulty);
const finished = computed(() => ['success', 'taken'].includes(result.value?.status));

let clockOffset = page.serverTimeMs - Date.now();
let timer;
let resizeObserver;
let resizeFrame;

function hover(event, mode) {
    if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, mode);
}

function select(pick) {
    if (pick.canUse && !pending.value && !attempt.value && !finished.value) {
        selectedId.value = pick.shareItemId;
    }
}

function stopTimer() {
    clearInterval(timer);
}

function tick() {
    if (!attempt.value || pending.value || manualCompletion.value) return;
    const start = Date.parse(attempt.value.started_at);
    const end = Date.parse(attempt.value.completes_at);
    const now = Date.now() + clockOffset;
    percent.value = Math.max(0, Math.min(100, (now - start) / Math.max(1, end - start) * 100));
    if (now >= end) complete();
}

function startTimer() {
    stopTimer();
    if (!attempt.value) return;
    timer = setInterval(tick, 100);
    tick();
}

function clearAttempt() {
    stopTimer();
    attempt.value = null;
    manualCompletion.value = false;
    percent.value = 0;
}

async function start() {
    if (!selected.value?.canUse || pending.value || attempt.value || finished.value) return;
    pending.value = true;
    result.value = null;
    message.value = '';
    try {
        const data = await chestRequest(page.urls.start, { lockpick_share_item_id: selectedId.value });
        clockOffset = data.server_time_ms - Date.now();
        selectedId.value = data.lockpick_share_item_id;
        attempt.value = data;
        rivals.value = data.competitors > 0 ? t('Сундук уже открывают. Победит первый успешный взлом.') : '';
    } catch (error) {
        message.value = error.message || t('Не удалось начать взлом.');
    } finally {
        pending.value = false;
        startTimer();
    }
}

async function complete() {
    if (!attempt.value || pending.value) return;
    pending.value = true;
    message.value = '';
    try {
        const data = await chestRequest(page.urls.complete);
        clearAttempt();
        result.value = data;
        if (data.status === 'failure') {
            window.hideItemTooltip?.();
            lockpicks.value = data.lockpicks;
            if (!selected.value?.canUse) selectedId.value = lockpicks.value.find(pick => pick.canUse)?.shareItemId ?? null;
            (window.parent.syncPlayerState || window.opener?.syncPlayerState)?.();
        } else if (finished.value) {
            updateChestBalance(data.money);
            window.parent.refreshGameFrameAfterLockpicking?.();
            if (data.status === 'taken') message.value = data.message;
        } else {
            message.value = data.message;
        }
    } catch (error) {
        if (error.status === 425 && error.data?.server_time_ms) {
            clockOffset = error.data.server_time_ms - Date.now();
            attempt.value = { ...attempt.value, completes_at: error.data.completes_at };
            return;
        }
        if (error.status === 409 || error.status === 422 || error.status === 404) {
            clearAttempt();
        } else if (attempt.value) {
            manualCompletion.value = true;
            stopTimer();
        }
        message.value = error.message || t('Не удалось завершить взлом.');
    } finally {
        pending.value = false;
    }
}

async function cancel() {
    if (!attempt.value || pending.value) return;
    pending.value = true;
    try {
        const data = await chestRequest(page.urls.cancel);
        clearAttempt();
        message.value = data.message;
    } catch (error) {
        if (error.status === 404) clearAttempt();
        message.value = error.message || t('Не удалось отменить взлом.');
    } finally {
        pending.value = false;
    }
}

function close() {
    if (typeof window.parent.closeLockpickingModal === 'function') {
        window.parent.closeLockpickingModal();
        return;
    }
    window.location.assign(page.source === 'inventory' ? page.backpackUrl : page.locationUrl);
}

function notifyModalSize() {
    cancelAnimationFrame(resizeFrame);
    resizeFrame = requestAnimationFrame(() => {
        if (frame.value) window.parent.resizeLockpickingModal?.(Math.ceil(frame.value.getBoundingClientRect().height));
    });
}

onMounted(() => {
    startTimer();
    window.addEventListener('pagehide', stopTimer);
    window.addEventListener('pageshow', startTimer);
    if (page.modal && typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(notifyModalSize);
        resizeObserver.observe(frame.value);
    }
    if (page.modal) notifyModalSize();
});

onBeforeUnmount(() => {
    stopTimer();
    window.removeEventListener('pagehide', stopTimer);
    window.removeEventListener('pageshow', startTimer);
    resizeObserver?.disconnect();
    cancelAnimationFrame(resizeFrame);
});
</script>

<template>
    <main ref="frame" class="lock-frame">
        <table class="lock-panel" border="0" cellspacing="0" cellpadding="0" role="presentation">
            <tbody>
                <tr>
                    <td width="8" height="10" class="gp-frame-tl"></td>
                    <td height="10" class="gp-frame-t"></td>
                    <td width="8" height="10" class="gp-frame-tr"></td>
                </tr>
                <tr>
                    <td width="8" class="gp-frame-l"><img :src="blank" width="8" alt=""></td>
                    <td class="gp-frame-bg">
                        <div class="lock-chest">
                            <span class="lock-icon"><img :src="page.image" alt=""></span>
                            <div class="lock-name">{{ page.name }}</div>
                            <div class="lock-stats">
                                {{ t('Навык:') }} <b>{{ page.skillLevel }}</b>, {{ t('сложность замка:') }} <b>{{ page.requiredSkill }}</b><br>
                                {{ t('Сложность:') }}
                                <span class="lock-difficulty" :class="'lock-difficulty--' + difficulty.level">{{ t(difficulty.label) }}</span>
                            </div>
                        </div>

                        <form method="post" :action="page.urls.start" :aria-busy="pending" @submit.prevent="start">
                            <div v-if="lockpicks.length" class="lockpick-choice">
                                <div class="lockpick-choice__title">{{ t('Выберите отмычку') }}</div>
                                <div class="lockpick-grid">
                                    <button v-for="pick in lockpicks" :key="pick.shareItemId" type="button"
                                            class="lockpick-card" :class="{ selected: pick.shareItemId === selectedId, unavailable: !pick.canUse }"
                                            :data-id="pick.shareItemId" :aria-label="pick.name + ' ×' + pick.count"
                                            :aria-pressed="pick.shareItemId === selectedId"
                                            :aria-disabled="!pick.canUse || Boolean(attempt) || finished || pending"
                                            @mouseenter="hover($event, 2)" @mouseleave="hover($event, 0)" @click="select(pick)">
                                        <img :src="pick.image" alt="">
                                        <span class="lockpick-card__count">×{{ pick.count }}</span>
                                    </button>
                                </div>
                            </div>

                            <div v-if="rivals && !finished" class="lock-warning">{{ rivals }}</div>
                            <div v-if="!selected?.canUse && !finished && result?.status !== 'failure'" class="lock-warning">
                                {{ t('В рюкзаке нет доступной по уровню отмычки. Она расходуется только при неудаче.') }}
                            </div>

                            <div v-if="attempt" class="lock-progress active">
                                <div class="lock-progress-label">{{ t('Вскрытие замка') }}</div>
                                <div class="rep-progress-bar" role="progressbar" :aria-label="t('Вскрытие замка')" :aria-valuenow="Math.floor(percent)">
                                    <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: percent + '%' }"></div></div>
                                    <div class="rep-progress-bar__border" aria-hidden="true">
                                        <div class="rep-progress-bar__border-left"></div>
                                        <div class="rep-progress-bar__border-right"></div>
                                        <div class="rep-progress-bar__border-center"></div>
                                    </div>
                                    <div class="rep-progress-bar__text">{{ Math.floor(percent) }}%</div>
                                </div>
                            </div>

                            <div class="lock-actions">
                                <span v-if="finished" class="butt1 pointer"><span>
                                    <input type="button" class="grnn" :value="t('Закрыть')" @click="close">
                                </span></span>
                                <template v-else-if="attempt">
                                    <span v-if="manualCompletion" class="butt1 pointer"><span>
                                        <input type="button" class="grnn" :value="t('Повторить попытку')" :disabled="pending" @click="complete">
                                    </span></span>
                                    <span class="butt1 pointer"><span>
                                        <input type="button" class="grnn" :value="t('Отменить')" :disabled="pending" @click="cancel">
                                    </span></span>
                                </template>
                                <span v-else class="butt1 pointer"><span>
                                    <input type="submit" class="grnn" :disabled="pending || !selected?.canUse"
                                           :value="t(result?.status === 'failure' ? 'Повторить попытку' : 'Начать взлом')">
                                </span></span>
                            </div>
                        </form>

                        <div class="lock-result" :class="{ visible: message || result }" role="status">
                            <div v-if="message" class="lock-result-block">{{ message }}</div>
                            <div v-if="result?.status === 'success'" class="lock-result-block">
                                <div class="lock-result-title">{{ result.loot.length ? t('Сундук успешно открыт. Найдено:') : result.message }}</div>
                                <div v-if="result.loot.length" class="lock-loot-grid">
                                    <span v-for="(item, index) in result.loot" :key="index" class="lock-loot-item"
                                          :data-id="item.share_item_id" :title="item.name"
                                          @mouseenter="hover($event, 2)" @mouseleave="hover($event, 0)">
                                        <img :src="item.image" :alt="item.name">
                                        <span v-if="item.reward_type === 'money'" class="lock-loot-count">+{{ moneyFormat.format(item.count) }}</span>
                                        <span v-else-if="item.count > 1" class="lock-loot-count">×{{ item.count }}</span>
                                    </span>
                                </div>
                                <div v-if="result.event_progress" class="lock-effect-card">
                                    {{ t('Событие: +') }}{{ result.event_progress.influence_awarded }}{{ t(' влияния. Ваш прогресс: ') }}{{ result.event_progress.player }}/{{ result.event_progress.limit }}.
                                </div>
                            </div>
                            <template v-else-if="result?.status === 'failure'">
                                <div class="lock-result-block">
                                    <div class="lock-result-title">{{ t(result.lockpick_broken
                                        ? 'Замок не поддался, отмычка сломана.'
                                        : 'Замок не поддался, но отмычка сохранилась.') }}</div>
                                    <div v-if="result.trap_avoided" class="lock-effect-card">{{ t('Ловушка обезврежена.') }}</div>
                                    <div v-if="result.trap_effect" class="lock-effect-card">
                                        <img v-if="result.trap_effect.image" :src="result.trap_effect.image" alt="">
                                        <span>{{ t('Получен эффект: ') }} <b>{{ result.trap_effect.name }}</b></span>
                                        <span class="lock-effect-tooltip">
                                            <b>{{ result.trap_effect.name }}</b>
                                            <span>{{ result.trap_effect.description || t('Негативный эффект ловушки.') }}</span>
                                            <span>{{ t('Длительность: ') }}{{ result.trap_effect.duration_seconds }} {{ t('сек.') }}</span>
                                        </span>
                                    </div>
                                    <div v-if="!result.has_lockpick" class="lock-no-lockpick">{{ t('Отмычек больше нет.') }}</div>
                                </div>
                                <div v-if="result.trap_damage > 0" class="lock-result-block lock-damage-block">
                                    {{ t('Получено повреждений: ') }}{{ result.trap_damage }} HP
                                </div>
                            </template>
                        </div>
                        <div v-if="!page.modal" class="lock-links">
                            <a :href="page.backpackUrl">{{ t('Рюкзак') }}</a> · <a :href="page.locationUrl">{{ t('Локация') }}</a>
                        </div>
                    </td>
                    <td width="8" class="gp-frame-r"><img :src="blank" width="8" alt=""></td>
                </tr>
                <tr>
                    <td width="8" height="10" class="gp-frame-bl"></td>
                    <td height="10" class="gp-frame-b"></td>
                    <td width="8" height="10" class="gp-frame-br"></td>
                </tr>
            </tbody>
        </table>
    </main>
</template>
