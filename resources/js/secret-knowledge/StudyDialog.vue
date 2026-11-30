<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { studyRequest } from './study-request';

const props = defineProps({
    bundle: { type: Object, required: true },
    labels: { type: Object, required: true },
    urls: { type: Object, required: true },
    bundles: { type: Number, required: true },
    initialStudy: { type: Object, default: null },
});
const emit = defineEmits(['progress']);
const dialog = ref(null);
const strip = ref(null);
const state = shallowRef(props.initialStudy);
const pending = ref(false);
const resultUnread = ref(false);
const finishRetry = ref(false);
const showProgress = ref(false);
const percent = ref(0);
const message = ref('');
const found = ref(false);
const line = shallowRef(null);
const manuscript = ref('');
const running = computed(() => Boolean(state.value) || pending.value || resultUnread.value);
let offset = (state.value?.server_time ?? Date.now()) - Date.now();
let timer;
let typing;

function stopTyping() {
    clearTimeout(typing);
    manuscript.value = '';
}

function writeManuscript(duration) {
    stopTyping();
    const choices = window.secretKnowledgeManuscripts;
    if (!dialog.value.open || !choices?.length) return;
    line.value = choices[Math.floor(Math.random() * choices.length)];
    const { text, rtl } = line.value;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        manuscript.value = text;
        return;
    }

    const letters = Array.from(text);
    const isStop = letter => /[.,;:—]/.test(letter);
    const weight = letters.reduce((sum, letter) => sum + (isStop(letter) ? 2.2 : 1), 0);
    const step = Math.max(20, Math.min(200, (duration - 800) / weight));
    let index = 0;
    function appendLetter() {
        manuscript.value += letters[index++];
        nextTick(() => {
            if (strip.value) strip.value.scrollLeft = rtl ? -strip.value.scrollWidth : strip.value.scrollWidth;
        });
        if (index < letters.length) {
            const pause = isStop(letters[index - 1]) ? step * 2.2 : step * (0.7 + Math.random() * 0.6);
            typing = setTimeout(appendLetter, pause);
        }
    }
    appendLetter();
}

function stopTimer() {
    clearInterval(timer);
}

function tick() {
    if (!state.value || pending.value || finishRetry.value) return;
    const { started_at, completes_at } = state.value;
    const now = Date.now() + offset;
    percent.value = Math.floor(Math.min(100, Math.max(0, (now - started_at) / Math.max(1, completes_at - started_at) * 100)));
    if (now >= completes_at + 350) complete();
}

function run() {
    stopTimer();
    showProgress.value = true;
    message.value = props.labels.study_running;
    writeManuscript(state.value.completes_at - (Date.now() + offset));
    timer = setInterval(tick, 100);
    tick();
}

async function start() {
    if (pending.value || state.value || props.bundles < 1) return;
    pending.value = true;
    found.value = false;
    showProgress.value = false;
    percent.value = 0;
    message.value = props.labels.study_running;
    try {
        const data = await studyRequest(props.urls.start, props.labels.network_error);
        offset = data.server_time - Date.now();
        state.value = data;
    } catch (error) {
        message.value = error.message || props.labels.network_error;
        resultUnread.value = !dialog.value?.open;
    } finally {
        pending.value = false;
        if (state.value && dialog.value) run();
    }
}

async function complete() {
    if (pending.value || !state.value) return;
    pending.value = true;
    stopTimer();
    stopTyping();
    try {
        const result = await studyRequest(props.urls.complete, props.labels.network_error, { token: state.value.token });
        emit('progress', result);
        message.value = result.message;
        found.value = Boolean(result.found);
        percent.value = 100;
        state.value = null;
        finishRetry.value = false;
    } catch (error) {
        message.value = error.message || props.labels.network_error;
        finishRetry.value = true;
    } finally {
        resultUnread.value = !dialog.value?.open;
        pending.value = false;
    }
}

async function cancel() {
    if (pending.value || !state.value) return;
    pending.value = true;
    try {
        const result = await studyRequest(props.urls.cancel, props.labels.network_error, { token: state.value.token });
        stopTimer();
        stopTyping();
        state.value = null;
        finishRetry.value = false;
        showProgress.value = false;
        message.value = result.message;
    } catch (error) {
        message.value = error.message || props.labels.network_error;
    } finally {
        pending.value = false;
    }
}

function open() {
    if (!dialog.value.open) dialog.value.showModal();
    if (resultUnread.value) {
        resultUnread.value = false;
    } else if (state.value) {
        if (!finishRetry.value && !pending.value) run();
    } else {
        start();
    }
}

onMounted(() => {
    if (state.value) open();
});
onBeforeUnmount(() => {
    stopTimer();
    stopTyping();
});
defineExpose({ open, running });
</script>

<template>
    <dialog ref="dialog" class="study-modal" aria-labelledby="secret-study-title" @close="stopTyping">
        <div class="study-modal__body popup_global_container">
            <div class="popup-top-left">
                <div class="popup-top-right">
                    <div class="popup-top-center">
                        <div id="secret-study-title" class="popup_global_title">{{ labels.study_title }}</div>
                    </div>
                </div>
                <button type="button" class="popup_global_close_btn" :aria-label="labels.close" autofocus @click="dialog.close()"></button>
            </div>
            <div class="popup-left-center"><div class="popup-right-center"><div class="popup_global_content" style="padding:8px 12px 3px;">
                <div class="study-modal__content">
                    <div class="study-modal__item"><img :src="bundle.image" width="60" height="60" :alt="bundle.name"></div>
                    <div class="study-progress" :style="{ visibility: showProgress ? 'visible' : 'hidden' }"
                         role="progressbar" :aria-label="labels.study_title" :aria-valuenow="percent">
                        <div class="study-progress__bg"><div class="study-progress__fill" :style="{ width: percent + '%' }"></div></div>
                        <div class="study-progress__border"><div class="study-progress__center"></div></div>
                        <div class="study-progress__text">{{ percent }}%</div>
                    </div>
                    <div class="study-modal__message" :class="{ 'is-found': found }" role="status">{{ message }}</div>
                    <div ref="strip" class="study-script" :lang="line?.lang" :dir="line?.rtl ? 'rtl' : 'ltr'"
                         :data-italic="line?.italic ? '1' : '0'" aria-hidden="true">{{ manuscript }}</div>
                    <div class="study-modal__actions" :aria-busy="pending">
                        <span v-if="state" class="butt1 pointer"><span>
                            <input type="button" class="grnn" :value="labels.study_cancel" :disabled="pending" @click="cancel">
                        </span></span>
                        <span v-if="finishRetry" class="butt1 pointer"><span>
                            <input type="button" class="grnn" :value="labels.retry_result" :disabled="pending" @click="complete">
                        </span></span>
                        <template v-if="!state">
                            <span v-if="bundles > 0" class="butt1 pointer"><span>
                                <input type="button" class="grnn" :value="labels.study_again" :disabled="pending" @click="start">
                            </span></span>
                            <span class="butt1 pointer"><span>
                                <input type="button" class="grnn" :value="labels.close" @click="dialog.close()">
                            </span></span>
                        </template>
                    </div>
                </div>
            </div></div></div>
            <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
        </div>
    </dialog>
</template>
