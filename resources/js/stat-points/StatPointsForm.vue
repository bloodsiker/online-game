<script setup>
import { computed, onMounted, reactive, ref } from 'vue';

const { data, actions } = defineProps({
    data: { type: Object, required: true },
    actions: { type: Object, required: true },
});

const translate = window.gameTranslate;
const stats = {
    strength: translate('Сила'), intuition: translate('Интуиция'), agility: translate('Ловкость'),
    intelligence: translate('Интеллект'), wisdom: translate('Мудрость'), endurance: translate('Выносливость'),
};
const amounts = reactive(Object.fromEntries(Object.keys(stats).map(key => [key, 0])));
const drafts = reactive(Object.fromEntries(Object.keys(stats).map(key => [key, '0'])));
const free = computed(() => data.free - Object.values(amounts).reduce((sum, amount) => sum + amount, 0));
const error = ref('');
const saving = ref(false);
const form = ref(null);

function setAmount(key, text, commit = false) {
    const available = free.value + amounts[key];
    const entered = /^\d+$/.test(String(text).trim()) ? Number(text) : 0;
    amounts[key] = Math.min(entered, available);
    drafts[key] = commit || entered > available ? String(amounts[key]) : text;
    error.value = '';
}

function editAmount(key, event) {
    const input = event.currentTarget;
    setAmount(key, input.value);
    if (input.value !== drafts[key]) input.value = drafts[key];
}

async function save() {
    if (saving.value || free.value === data.free) return;

    saving.value = true;
    error.value = '';
    try {
        const response = await window.GameActionRequest.request(data.saveUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(amounts),
        });
        const result = await response.json();
        if (response.ok && result.status === 'ok') {
            actions.saved(result);
        } else {
            error.value = result.message || translate('Не удалось выполнить действие.');
            if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        }
    } catch {
        error.value = translate('Не удалось выполнить действие.');
    } finally {
        saving.value = false;
    }
}

onMounted(() => form.value.querySelector('input[inputmode="numeric"]')?.focus());
</script>

<template>
    <form ref="form" :action="data.saveUrl" method="post" @submit.prevent="save">
        <div class="pts-form__free">{{ translate('Свободно очков:') }} <b>{{ free }}</b></div>

        <div v-for="(label, key) in stats" :key="key" class="pts-form__row">
            <label :for="`ptsi-${key}`">{{ label }}</label>
            <span class="pts-form__base">
                <b>{{ data.bases[key] + amounts[key] }}</b>
                <span v-if="data.full[key] !== data.bases[key]" class="pts-form__bonus"
                      :class="{ 'is-negative': data.full[key] < data.bases[key] }">
                    ({{ data.full[key] > data.bases[key] ? '+' : '' }}{{ data.full[key] - data.bases[key] }})
                </span>
            </span>
            <div class="pts-form__field">
                <button type="button" :aria-label="`${translate('Уменьшить кол-во')}: ${label}`"
                        :disabled="saving || amounts[key] === 0" @click="setAmount(key, amounts[key] - 1, true)">−</button>
                <input :id="`ptsi-${key}`" :name="key" :value="drafts[key]" type="text" inputmode="numeric" autocomplete="off" :disabled="saving"
                       @input="editAmount(key, $event)" @blur="setAmount(key, drafts[key], true)">
                <button type="button" :aria-label="`${translate('Увеличить кол-во')}: ${label}`"
                        :disabled="saving || free === 0" @click="setAmount(key, amounts[key] + 1, true)">+</button>
            </div>
            <span class="pts-form__total">= <b>{{ data.full[key] + amounts[key] }}</b></span>
        </div>

        <div v-if="error" class="pts-form__error" role="alert">{{ error }}</div>

        <div class="pts-form__actions">
            <b class="butt1 pointer"><b><input type="submit" :value="translate('Сохранить')" :disabled="saving || free === data.free"></b></b>
            <b class="butt1 pointer"><b><input type="button" :value="translate('Отменить')" @click="actions.close"></b></b>
        </div>
    </form>
</template>
