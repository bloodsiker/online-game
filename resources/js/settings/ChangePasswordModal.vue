<script setup>
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    labels: { type: Object, required: true },
    route: { type: String, required: true },
});
const emit = defineEmits(['close']);

const form = ref(null);
const modal = ref(null);
const currentPassword = ref(null);
const confirmation = ref(null);
const password = ref('');
const confirmationValue = ref('');
const submitting = ref(false);
const message = ref('');
const success = ref(false);

const mismatch = computed(() => confirmationValue.value.length > 0 && password.value !== confirmationValue.value);

function reset() {
    form.value?.reset();
    password.value = '';
    confirmationValue.value = '';
    submitting.value = false;
    message.value = '';
    success.value = false;
    confirmation.value?.setCustomValidity('');
}

function close() {
    if (submitting.value) return;
    emit('close');
}

function trap(event) {
    if (event.key === 'Tab') {
        const controls = [...(modal.value?.querySelectorAll('input, button') ?? [])]
            .filter(control => !control.disabled && control.type !== 'hidden');
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last?.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first?.focus();
        }
    }
}

function validateConfirmation() {
    confirmation.value?.setCustomValidity(mismatch.value ? props.labels.password_mismatch : '');
}

function showMessage(text, isSuccess = false) {
    message.value = text;
    success.value = isSuccess;
}

async function submit() {
    if (submitting.value) return;
    if (mismatch.value) {
        validateConfirmation();
        confirmation.value?.focus();
        confirmation.value?.reportValidity();
        return;
    }

    submitting.value = true;
    showMessage('');
    try {
        const response = await window.GameActionRequest.request(props.route, {
            method: 'POST',
            body: new FormData(form.value),
            headers: { Accept: 'application/json' },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const errors = Object.values(data.errors ?? {}).flat();
            const fallback = response.status === 419 ? props.labels.session_expired
                : response.status === 429 ? props.labels.too_many_attempts
                : response.status === 401 ? props.labels.login_again
                : props.labels.password_failed;
            showMessage(errors.join(' ') || fallback);
            return;
        }
        reset();
        showMessage(data.message || props.labels.password_changed, true);
    } catch {
        showMessage(props.labels.connection_failed);
    } finally {
        submitting.value = false;
    }
}

watch(() => props.open, async isOpen => {
    if (!isOpen) return;
    reset();
    await nextTick();
    currentPassword.value?.focus();
});
</script>

<template>
    <template v-if="open">
        <div class="password-overlay" @click="close"></div>
        <div ref="modal" class="password-modal" role="dialog" aria-modal="true" aria-labelledby="password-modal-title"
             @keydown.esc.stop.prevent="close" @keydown="trap">
            <div class="popup_global_container">
                <div class="popup-top-left">
                    <div class="popup-top-right"><div class="popup-top-center">
                        <div id="password-modal-title" class="popup_global_title">{{ labels.change_password }}</div>
                    </div></div>
                    <button class="popup_global_close_btn" type="button" :aria-label="labels.cancel_action" @click="close"></button>
                </div>
                <div class="popup-left-center"><div class="popup-right-center">
                    <div class="popup_global_content">
                        <form ref="form" @submit.prevent="submit">
                            <div class="password-field">
                                <label for="change-current-password">{{ labels.current_password }}</label>
                                <div class="profile-input-wrap"><div class="profile-input-inner">
                                    <input id="change-current-password" ref="currentPassword" name="current_password"
                                           type="password" autocomplete="current-password" required>
                                </div></div>
                            </div>
                            <div class="password-field">
                                <label for="change-password">{{ labels.new_password }}</label>
                                <div class="profile-input-wrap"><div class="profile-input-inner">
                                    <input id="change-password" v-model="password" name="password" type="password"
                                           autocomplete="new-password" minlength="8" maxlength="72" required>
                                </div></div>
                            </div>
                            <div class="password-field">
                                <label for="change-password-confirmation">{{ labels.confirm_password }}</label>
                                <div class="profile-input-wrap"><div class="profile-input-inner">
                                    <input id="change-password-confirmation" ref="confirmation" v-model="confirmationValue"
                                           name="password_confirmation" type="password" autocomplete="new-password"
                                           minlength="8" maxlength="72" required aria-describedby="password-confirmation-error"
                                           :aria-invalid="mismatch" @input="validateConfirmation">
                                </div></div>
                                <div v-if="mismatch" id="password-confirmation-error" class="password-field-error" aria-live="polite">
                                    {{ labels.password_mismatch }}
                                </div>
                            </div>
                            <div v-if="message" class="password-message" :class="{ 'is-success': success }" role="status" aria-live="polite">
                                {{ message }}
                            </div>
                            <div class="password-actions">
                                <span class="butt1 pointer"><span><input type="submit" :value="submitting ? labels.saving : labels.save" :disabled="submitting || mismatch"></span></span>
                                <span class="butt1 pointer"><span><input type="button" :value="labels.cancel_action" :disabled="submitting" @click="close"></span></span>
                            </div>
                        </form>
                    </div>
                </div></div>
                <div class="popup-left-bottom"><div class="popup-right-bottom"><div class="popup-bottom-center"></div></div></div>
            </div>
        </div>
    </template>
</template>
