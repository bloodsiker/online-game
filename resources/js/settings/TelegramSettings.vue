<script setup>
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

const props = defineProps({
    telegram: { type: Object, required: true },
    labels: { type: Object, required: true },
    ui: { type: Object, required: true },
    linkRoute: { type: String, required: true },
    unlinkRoute: { type: String, required: true },
});

const current = reactive({ ...props.telegram });
const open = ref(false);
const busy = ref(false);
const message = ref('');
const ready = ref(false);
const link = ref('');
const status = ref('');
const statusError = ref(false);
const closeButton = ref(null);
let activeRequest = null;

watch(() => props.telegram, value => Object.assign(current, value));

function validLink(value) {
    try {
        const url = new URL(value);
        if (url.origin !== 'https://t.me' || url.username || url.password) return null;
        return url.href;
    } catch {
        return null;
    }
}

async function openModal() {
    open.value = true;
    message.value = '';
    const previous = current.link ? validLink(current.link) : null;
    if (previous) {
        link.value = previous;
        ready.value = true;
    } else {
        ready.value = false;
    }
    await nextTick();
    closeButton.value?.focus();
}

function close() {
    activeRequest?.abort();
    activeRequest = null;
    open.value = false;
    busy.value = false;
    status.value = '';
    statusError.value = false;
}

function fallback(statusCode) {
    return statusCode === 419 ? props.ui.session_expired
        : statusCode === 429 ? props.ui.too_many_attempts
        : statusCode === 401 ? props.ui.login_again
        : props.labels.link_failed;
}

async function connect() {
    await openModal();
    message.value = props.labels.preparing;
    busy.value = true;
    const controller = new AbortController();
    activeRequest = controller;
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
        const response = await window.GameActionRequest.request(props.linkRoute, {
            method: 'POST',
            body: new URLSearchParams(),
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        const data = await response.json().catch(() => ({}));
        if (activeRequest !== controller) return;
        const url = !response.ok || data.ok !== true || typeof data.url !== 'string' ? null : validLink(data.url);
        if (!url) {
            const errors = Object.values(data.errors ?? {}).flat();
            message.value = errors.join(' ') || fallback(response.status);
            return;
        }
        current.link = url;
        link.value = url;
        ready.value = true;
        message.value = '';
    } catch {
        if (activeRequest === controller) message.value = props.ui.connection_failed;
    } finally {
        clearTimeout(timeout);
        if (activeRequest === controller) {
            activeRequest = null;
            busy.value = false;
        }
    }
}

async function unlink() {
    if (busy.value) return;
    busy.value = true;
    status.value = '';
    try {
        const response = await window.GameActionRequest.request(props.unlinkRoute, {
            method: 'DELETE',
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            status.value = fallback(response.status);
            statusError.value = true;
            return;
        }
        current.linked = false;
        current.username = null;
        current.telegramUserId = null;
        current.link = null;
        status.value = data.message || props.labels.unlinked;
        statusError.value = false;
    } catch {
        status.value = props.ui.connection_failed;
        statusError.value = true;
    } finally {
        busy.value = false;
    }
}

onMounted(() => {
    if (current.link) openModal();
});

onBeforeUnmount(() => {
    activeRequest?.abort();
});
</script>

<template>
    <section class="game-settings game-settings-section" aria-labelledby="telegram-settings-title">
        <h2 id="telegram-settings-title">Telegram</h2>
        <div style="padding:0 10px;line-height:1.6">
            <p>{{ labels.description }}</p>
            <template v-if="current.linked">
                <p><b>{{ labels.linked }}</b>
                    {{ current.username ? `@${current.username}` : current.telegramUserId }}
                </p>
                <p class="telegram-settings-actions">
                    <span class="butt1 pointer"><span><input type="button" :value="labels.unlink" :disabled="busy" @click="unlink"></span></span>
                </p>
            </template>
            <template v-else-if="current.available">
                <p class="telegram-settings-actions">
                    <span class="butt1 pointer"><span><input type="button" :value="labels.connect" :disabled="busy" @click="connect"></span></span>
                </p>
            </template>
            <p v-else>{{ labels.unavailable }}</p>
            <p v-if="status" class="password-message" :class="{ 'is-success': !statusError }" role="status">{{ status }}</p>
        </div>
    </section>

    <template v-if="open">
        <div class="telegram-overlay" @click="close"></div>
        <div class="telegram-modal" role="dialog" aria-modal="true" aria-labelledby="telegram-link-title"
             :aria-busy="busy" @keydown.esc.stop.prevent="close">
            <div class="popup_global_container">
                <div class="popup-top-left">
                    <div class="popup-top-right"><div class="popup-top-center">
                        <div id="telegram-link-title" class="popup_global_title">{{ labels.connect }}</div>
                    </div></div>
                    <button ref="closeButton" class="popup_global_close_btn" type="button" :aria-label="ui.close" @click="close"></button>
                </div>
                <div class="popup-left-center"><div class="popup-right-center">
                    <div class="popup_global_content">
                        <p v-if="message" role="status" aria-live="polite">{{ message }}</p>
                        <div v-if="ready">
                            <p>{{ current.instructions }}</p>
                            <p class="telegram-modal__link">
                                <a :href="link" target="_blank" rel="noopener noreferrer" referrerpolicy="no-referrer">{{ labels.open_bot }}</a>
                            </p>
                            <p>{{ labels.refresh_hint }}</p>
                        </div>
                        <div class="telegram-modal__actions">
                            <span class="butt1 pointer"><span><input type="button" :value="ui.close" data-telegram-close @click="close"></span></span>
                        </div>
                    </div>
                </div></div>
                <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
            </div>
        </div>
    </template>
</template>
