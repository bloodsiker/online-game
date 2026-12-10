<script setup>
import { ref } from 'vue';
import { useGamePage } from '../shared/useGamePage';
import GameSettingsForm from './GameSettingsForm.vue';
import ProfileForm from './ProfileForm.vue';
import TelegramSettings from './TelegramSettings.vue';

const props = defineProps({ page: { type: Object, required: true } });
const reload = ref(false);

const api = useGamePage(props.page, {
    valid: value => Boolean(value?.labels && value?.routes && value?.tab),
    fallback: props.page.labels.settings_refresh_failed,
    result: data => {
        if (data?.reload) reload.value = true;
    },
});

const page = api.page;
const busy = api.busy;
const message = api.message;
const failed = api.failed;

async function saveGame(body) {
    reload.value = false;
    await api.mutate(page.value.routes.update, body);
    if (!reload.value) return;
    reload.value = false;
    if (window.top !== window) window.top.location.reload();
    else window.location.replace(page.value.routes.game);
}

async function saveProfile(body) {
    await api.mutate(page.value.routes.profileUpdate, body);
}

function repeatTutorial() {
    const body = new FormData();
    body.set('character_tutorial_pending', '1');
    return saveGame(body);
}
</script>

<template>
    <section class="settings-frame">
        <table class="settings-tabs" cellpadding="0" cellspacing="0" :aria-label="page.labels.settings_sections">
            <tbody><tr>
                <template v-for="tab in page.tabs" :key="tab.key">
                    <td><img :src="`/img/bg/btn/btn-left${tab.key === page.tab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
                    <td class="settings-tab" :class="{ active: tab.key === page.tab }"
                        :style="{ backgroundImage: `url(/img/bg/btn/btn-cent${tab.key === page.tab ? 2 : 1}.gif)` }">
                        <a :href="tab.url" @click="api.follow($event, tab.url)">{{ tab.label }}</a>
                    </td>
                    <td><img :src="`/img/bg/btn/btn-right${tab.key === page.tab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
                </template>
            </tr></tbody>
        </table>

        <div v-if="message" class="password-message" :class="{ 'is-success': !failed }" role="status" aria-live="polite">
            {{ message }}
        </div>

        <section v-if="page.tab === 'game'" class="game-settings game-settings-section" aria-labelledby="tutorial-settings-title">
            <h2 id="tutorial-settings-title">{{ page.labels.tutorialTitle }}</h2>
            <p class="game-settings-note">{{ page.labels.tutorialHint }}</p>
            <div class="game-settings-actions">
                <span class="butt1 pointer"><span><input type="button" :value="page.labels.repeatTutorial"
                    :disabled="busy" @click="repeatTutorial"></span></span>
            </div>
        </section>

        <GameSettingsForm v-if="page.tab === 'game'" :game="page.game" :labels="page.labels" :routes="page.routes"
                          :busy="busy" :on-save="saveGame" />
        <ProfileForm v-else :profile="page.profile" :labels="page.labels" :busy="busy" :on-save="saveProfile" />

        <TelegramSettings v-if="page.tab === 'game'" :telegram="page.game.telegram" :labels="page.telegramLabels"
                          :ui="page.labels" :link-route="page.routes.telegramLink" :unlink-route="page.routes.telegramUnlink" />
    </section>
</template>
