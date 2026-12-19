<script setup>
import { computed, reactive, watch } from 'vue';
import SettingsSelect from './SettingsSelect.vue';
import MarkupEditor from './MarkupEditor.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    labels: { type: Object, required: true },
    busy: { type: Boolean, default: false },
    onSave: { type: Function, required: true },
});

const form = reactive({
    real_name: '',
    birth_day: '',
    birth_month: '',
    birth_year: '',
    residence: '',
    motto: '',
    about: '',
    notes: '',
});

const dayOptions = computed(() => [
    { value: '', label: '--' },
    ...Array.from({ length: 31 }, (_, index) => ({
        value: index + 1,
        label: String(index + 1).padStart(2, '0'),
    })),
]);
const monthOptions = computed(() => [
    { value: '', label: '--' },
    ...(props.profile.months ?? []).map((label, index) => ({ value: index + 1, label })),
]);
const yearOptions = computed(() => [
    { value: '', label: '--' },
    ...(props.profile.years ?? []).map(year => ({ value: year, label: String(year) })),
]);

function sync(profile) {
    form.real_name = profile.real_name ?? '';
    form.birth_day = profile.birth_day ?? '';
    form.birth_month = profile.birth_month ?? '';
    form.birth_year = profile.birth_year ?? '';
    form.residence = profile.residence ?? '';
    form.motto = profile.motto ?? '';
    form.about = profile.about ?? '';
    form.notes = profile.notes ?? '';
}

watch(() => props.profile, sync, { immediate: true });

function submit() {
    if (props.busy) return;
    const body = new URLSearchParams();
    body.set('real_name', form.real_name);
    body.set('birth_day', String(form.birth_day));
    body.set('birth_month', String(form.birth_month));
    body.set('birth_year', String(form.birth_year));
    body.set('residence', form.residence);
    body.set('motto', form.motto);
    body.set('about', form.about);
    body.set('notes', form.notes);
    props.onSave(body);
}
</script>

<template>
    <form class="profile-form" @submit.prevent="submit">
        <table class="profile-table">
            <tbody>
            <tr>
                <th><label for="profile-name">{{ labels.real_name }}</label></th>
                <td><div class="profile-input-wrap"><div class="profile-input-inner">
                    <input id="profile-name" v-model="form.real_name" name="real_name" type="text" maxlength="32" autocomplete="given-name">
                </div></div></td>
            </tr>
            <tr>
                <th>{{ labels.birth_date }}</th>
                <td>
                    <div class="profile-birthday">
                        <SettingsSelect v-model="form.birth_day" name="birth_day" :label="labels.birth_day" :options="dayOptions" />
                        <SettingsSelect v-model="form.birth_month" name="birth_month" :label="labels.birth_month" :options="monthOptions" />
                        <SettingsSelect v-model="form.birth_year" name="birth_year" :label="labels.birth_year" :options="yearOptions" />
                    </div>
                </td>
            </tr>
            <tr>
                <th><label for="profile-residence">{{ labels.residence }}</label></th>
                <td><div class="profile-input-wrap"><div class="profile-input-inner">
                    <input id="profile-residence" v-model="form.residence" name="residence" type="text" maxlength="100" autocomplete="address-level2">
                </div></div></td>
            </tr>
            <tr>
                <th><label for="profile-motto">{{ labels.motto }}</label></th>
                <td><div class="profile-input-wrap"><div class="profile-input-inner">
                    <input id="profile-motto" v-model="form.motto" name="motto" type="text" maxlength="150">
                </div></div></td>
            </tr>
            <tr>
                <th><label for="profile-about">{{ labels.about }}</label></th>
                <td><textarea id="profile-about" v-model="form.about" name="about" class="profile-textarea" maxlength="5000"></textarea></td>
            </tr>
            <tr>
                <th><label for="profile-notes">{{ labels.notes }}</label></th>
                <td>
                    <MarkupEditor id="profile-notes" v-model="form.notes" name="notes" :labels="labels" :markup="profile.markup" describedby="profile-notes-hint" />
                    <div id="profile-notes-hint" class="profile-hint">{{ labels.notes_hint }} {{ labels.markup_hint }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="profile-actions">
                    <span class="butt1 pointer"><span><input type="submit" :value="labels.save" :disabled="busy"></span></span>
                </td>
            </tr>
            </tbody>
        </table>
    </form>
</template>
