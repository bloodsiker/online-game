<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import SettingField from './SettingField.vue';
import SettingsSelect from './SettingsSelect.vue';
import HotkeysEditor from './HotkeysEditor.vue';
import ChangePasswordModal from './ChangePasswordModal.vue';
import { getTimezoneOptions } from '../chat/timezones.js';

const props = defineProps({
    game: { type: Object, required: true },
    labels: { type: Object, required: true },
    routes: { type: Object, required: true },
    busy: { type: Boolean, default: false },
    onSave: { type: Function, required: true },
});

const settings = props.game.settings;
const form = reactive({
    language: settings.language ?? 'ru',
    chat_time_mode: settings.chat_time_mode ?? 'server',
    chat_timezone: settings.chat_timezone ?? 'Europe/Kyiv',
    chat_keep_private_recipient: settings.chat_keep_private_recipient !== false,
    chat_sound_enabled: Boolean(settings.chat_sound_enabled),
    volume: Number(settings.volume ?? 50),
    sound_mention: Number(settings.sound_mention ?? 0),
    sound_private: Number(settings.sound_private ?? 0),
    sound_clan: Number(settings.sound_clan ?? 0),
    sound_trade: Number(settings.sound_trade ?? 0),
    mute_open_chat: Boolean(settings.mute_open_chat),
    sound_battle: Number(settings.sound_battle ?? 0),
    sound_dungeon: Number(settings.sound_dungeon ?? 0),
    sound_mail: Number(settings.sound_mail ?? 0),
    sound_gathering: Number(settings.sound_gathering ?? 0),
    auto_loot_enabled: Boolean(props.game.autoLootAvailable && settings.auto_loot_enabled),
    show_map: Boolean(settings.show_map),
    show_hotbar: Boolean(settings.show_hotbar),
    map_side: settings.map_side ?? 'right',
    show_item_tooltips: Boolean(settings.show_item_tooltips),
    weather_effects: Boolean(settings.weather_effects),
    battle_monster_images: settings.battle_monster_images !== false,
    low_health_warning: settings.low_health_warning !== false,
    catch_up_actions: Boolean(settings.catch_up_actions),
    hidden_players_maps: (settings.hidden_players_maps ?? []).map(Number),
    hotkeys: Object.fromEntries(props.game.hotkeys.map(row => [row.action, row.value ?? row.default])),
    magicHotkeys: Object.fromEntries(props.game.magicHotkeys.map(row => [row.id, row.value ?? ''])),
});

const passwordOpen = ref(false);
const volumeFill = computed(() => `${form.volume}%`);
const mapSideOptions = computed(() => [
    { value: 'right', label: props.labels.map_right },
    { value: 'left', label: props.labels.map_left },
]);
const chatTimeModeOptions = computed(() => [
    { value: 'server', label: props.labels.server_time },
    { value: 'local', label: props.labels.local_time },
]);
const timezoneOptions = computed(() => getTimezoneOptions(form.chat_timezone));
const soundFields = [
    ['sound_mention', 'sound_mention'],
    ['sound_private', 'sound_private'],
    ['sound_clan', 'clan'],
    ['sound_trade', 'sound_trade'],
];
const eventSoundFields = [
    ['sound_battle', 'sound_battle'],
    ['sound_dungeon', 'sound_dungeon'],
    ['sound_mail', 'sound_mail'],
    ['sound_gathering', 'sound_gathering'],
];

const audio = new Audio();
audio.preload = 'none';

function stopPreview() {
    audio.pause();
    try {
        audio.currentTime = 0;
    } catch {
        // The audio element may not have a source yet.
    }
}

function preview(field) {
    const sound = Number(form[field]);
    if (!Number.isInteger(sound) || sound < 1 || sound > 6) return;
    stopPreview();
    audio.src = `${props.game.soundBase}notification-${sound}.mp3`;
    audio.volume = Math.min(100, Math.max(0, Number(form.volume))) / 100;
    audio.play().catch(() => {});
}

function selectSound(field) {
    stopPreview();
    if (!Number(form[field])) return;
}

function submit() {
    if (props.busy) return;
    const body = new URLSearchParams();
    body.set('language', form.language);
    body.set('chat_time_mode', form.chat_time_mode);
    body.set('chat_timezone', form.chat_timezone);
    const booleans = [
        'chat_keep_private_recipient', 'chat_sound_enabled', 'mute_open_chat', 'show_map', 'show_hotbar',
        'show_item_tooltips', 'weather_effects', 'battle_monster_images', 'low_health_warning', 'catch_up_actions',
    ];
    booleans.forEach(field => body.set(field, form[field] ? '1' : '0'));
    if (props.game.autoLootAvailable) {
        body.set('auto_loot_enabled', form.auto_loot_enabled ? '1' : '0');
    }
    body.set('volume', String(form.volume));
    [...soundFields, ...eventSoundFields].forEach(([field]) => body.set(field, String(form[field])));
    body.set('map_side', form.map_side);
    Object.entries(form.hotkeys).forEach(([action, code]) => body.set(`hotkeys[${action}]`, code));
    Object.entries(form.magicHotkeys).forEach(([id, code]) => body.set(`magic_hotkeys[${id}]`, code));
    body.append('hidden_players_maps[]', '0');
    form.hidden_players_maps.forEach(id => body.append('hidden_players_maps[]', String(id)));
    props.onSave(body);
}

onBeforeUnmount(stopPreview);
</script>

<template>
    <form class="game-settings" @submit.prevent="submit">
        <section class="game-settings-section">
            <h2>{{ labels.language }}</h2>
            <div class="game-settings-grid">
                <SettingField :label="labels.language" label-for="setting-language" :hint="labels.language_hint">
                    <SettingsSelect v-model="form.language" name="language" :label="labels.language" :options="game.languages" />
                </SettingField>
            </div>
        </section>

        <section class="game-settings-section">
            <h2>{{ labels.chat }}</h2>
            <div class="game-settings-grid">
                <SettingField :label="labels.chat_time_mode" label-for="setting-chat-time-mode" :hint="labels.chat_time_mode_hint">
                    <SettingsSelect id="setting-chat-time-mode" v-model="form.chat_time_mode" name="chat_time_mode"
                                    :label="labels.chat_time_mode" :options="chatTimeModeOptions" />
                </SettingField>

                <SettingField v-if="form.chat_time_mode === 'local'" :label="labels.chat_timezone" label-for="setting-chat-timezone" :hint="labels.chat_timezone_hint">
                    <SettingsSelect id="setting-chat-timezone" v-model="form.chat_timezone" name="chat_timezone"
                                    :label="labels.chat_timezone" :options="timezoneOptions" />
                </SettingField>

                <SettingField :label="labels.chat_keep_private_recipient" label-for="setting-chat-keep-private-recipient"
                              :hint="labels.chat_keep_private_recipient_hint">
                    <input id="setting-chat-keep-private-recipient" v-model="form.chat_keep_private_recipient" class="game-settings-checkbox" type="checkbox">
                </SettingField>

                <SettingField :label="labels.chat_sound_enabled" label-for="setting-chat-sound-enabled"
                              :hint="labels.chat_sound_enabled_hint">
                    <input id="setting-chat-sound-enabled" v-model="form.chat_sound_enabled" class="game-settings-checkbox" type="checkbox">
                </SettingField>

                <SettingField :label="labels.volume" label-for="setting-volume" :hint="labels.volume_hint">
                    <input id="setting-volume" v-model.number="form.volume" class="game-settings-volume" type="range" min="0" max="100"
                           :style="{ '--volume-fill': volumeFill }">
                </SettingField>

                <SettingField v-for="[field, labelKey] in soundFields" :key="field" :label="labels[labelKey]"
                              :label-for="`setting-${field}`" :hint="labels[`${field}_hint`]">
                    <SettingsSelect :id="`setting-${field}`" v-model="form[field]" :name="field" :label="labels[labelKey]"
                                    :options="game.soundOptions" @update:model-value="selectSound(field)" />
                    <button type="button" class="settings-sound-preview" :disabled="!Number(form[field])"
                            :title="labels.preview_sound" :aria-label="labels.preview_sound_label.replace(':label', labels[labelKey])"
                            @click="preview(field)">&#9835;</button>
                </SettingField>

                <SettingField :label="labels.mute_open_chat" label-for="setting-mute-open-chat" :hint="labels.mute_open_chat_hint">
                    <input id="setting-mute-open-chat" v-model="form.mute_open_chat" class="game-settings-checkbox" type="checkbox">
                </SettingField>
            </div>
        </section>

        <section class="game-settings-section">
            <h2>{{ labels.event_sounds }}</h2>
            <div class="game-settings-grid">
                <SettingField v-for="[field, labelKey] in eventSoundFields" :key="field" :label="labels[labelKey]"
                              :label-for="`setting-${field}`" :hint="labels[`${field}_hint`]">
                    <SettingsSelect :id="`setting-${field}`" v-model="form[field]" :name="field" :label="labels[labelKey]"
                                    :options="game.soundOptions" @update:model-value="selectSound(field)" />
                    <button type="button" class="settings-sound-preview" :disabled="!Number(form[field])"
                            :title="labels.preview_sound" :aria-label="labels.preview_sound_label.replace(':label', labels[labelKey])"
                            @click="preview(field)">&#9835;</button>
                </SettingField>
            </div>
        </section>

        <section class="game-settings-section">
            <h2>{{ labels.loot }}</h2>
            <div class="game-settings-grid">
                <SettingField :label="labels.auto_loot" label-for="setting-auto-loot"
                              :hint="game.autoLootAvailable ? labels.auto_loot_hint : labels.auto_loot_requires_premium"
                              :disabled="!game.autoLootAvailable">
                    <input id="setting-auto-loot" v-model="form.auto_loot_enabled" class="game-settings-checkbox" type="checkbox"
                           :disabled="!game.autoLootAvailable">
                </SettingField>
            </div>
        </section>

        <section class="game-settings-section">
            <h2>{{ labels.security }}</h2>
            <div class="game-settings-security">
                <span class="butt1 pointer"><span><input type="button" :value="labels.change_password" @click="passwordOpen = true"></span></span>
            </div>
        </section>

        <section class="game-settings-section">
            <h2>{{ labels.interface }}</h2>
            <div class="game-settings-grid">
                <SettingField :label="labels.show_map" label-for="setting-show-map" :hint="labels.show_map_hint">
                    <input id="setting-show-map" v-model="form.show_map" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.show_hotbar" label-for="setting-show-hotbar" :hint="labels.show_hotbar_hint">
                    <input id="setting-show-hotbar" v-model="form.show_hotbar" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.map_side" label-for="setting-map-side" :hint="labels.map_side_hint">
                    <SettingsSelect id="setting-map-side" v-model="form.map_side" name="map_side" :label="labels.map_side"
                                    :options="mapSideOptions" />
                </SettingField>
                <SettingField :label="labels.show_item_tooltips" label-for="setting-show-item-tooltips"
                              :hint="labels.show_item_tooltips_hint">
                    <input id="setting-show-item-tooltips" v-model="form.show_item_tooltips" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.weather_effects" label-for="setting-weather-effects" :hint="labels.weather_effects_hint">
                    <input id="setting-weather-effects" v-model="form.weather_effects" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.battle_monster_images" label-for="setting-battle-monster-images" :hint="labels.battle_monster_images_hint">
                    <input id="setting-battle-monster-images" v-model="form.battle_monster_images" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.low_health_warning" label-for="setting-low-health-warning" :hint="labels.low_health_warning_hint">
                    <input id="setting-low-health-warning" v-model="form.low_health_warning" class="game-settings-checkbox" type="checkbox">
                </SettingField>
                <SettingField :label="labels.catch_up_actions" label-for="setting-catch-up-actions" :hint="labels.catch_up_actions_hint">
                    <input id="setting-catch-up-actions" v-model="form.catch_up_actions" class="game-settings-checkbox" type="checkbox">
                </SettingField>
            </div>
        </section>

        <HotkeysEditor :hotkeys="form.hotkeys" :magic-hotkeys="form.magicHotkeys"
                       :rows="game.hotkeys" :magic-rows="game.magicHotkeys"
                       :forbidden="game.forbiddenKeys" :labels="labels"
                       @update:hotkeys="form.hotkeys = $event"
                       @update:magicHotkeys="form.magicHotkeys = $event" />

        <section v-if="game.visibilityMaps.length" class="game-settings-section">
            <h2>{{ labels.hidden_players_maps }}</h2>
            <p class="game-settings-note">{{ labels.hidden_players_maps_note }}</p>
            <div class="game-settings-grid">
                <SettingField v-for="map in game.visibilityMaps" :key="map.id" :label="map.name"
                              :label-for="`setting-hidden-players-map-${map.id}`" :hint="labels.hidden_players_maps_hint">
                    <input :id="`setting-hidden-players-map-${map.id}`" v-model="form.hidden_players_maps"
                           class="game-settings-checkbox" type="checkbox" :value="map.id">
                </SettingField>
            </div>
        </section>

        <div class="game-settings-actions">
            <span class="butt1 pointer"><span><input type="submit" :value="labels.save_changes" :disabled="busy"></span></span>
            <p class="profile-preview-note">{{ labels.settings_note }}</p>
        </div>
    </form>

    <ChangePasswordModal :open="passwordOpen" :labels="labels" :route="routes.passwordUpdate" @close="passwordOpen = false" />
</template>
