<script setup>
import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { t } from '../shop/display.js';
import ClanMembers from './ClanMembers.vue';
import ClanRoles from './ClanRoles.vue';
import ClanInformation from './ClanInformation.vue';
import ClanCharacteristics from './ClanCharacteristics.vue';
import ClanSkills from './ClanSkills.vue';
import ClanQuests from './ClanQuests.vue';
import ClanBoss from './ClanBoss.vue';
import ClanWarehouseContents from './ClanWarehouseContents.vue';
import ClanLogs from './ClanLogs.vue';

const props = defineProps({
    page: { type: Object, required: true },
    tabs: { type: Array, required: true },
    message: String,
});
const sections = {
    member: ClanMembers, role: ClanRoles, information: ClanInformation, characteristics: ClanCharacteristics,
    skills: ClanSkills, quests: ClanQuests, boss: ClanBoss, storage: ClanWarehouseContents, logs: ClanLogs,
};
const page = shallowRef(props.page);
const busy = ref(false);
const stale = ref(false);
const message = ref(props.message || '');
const failed = ref(false);
const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
let currentUrl = window.location.href;
let pendingNavigation;

function notice(text, error = false) {
    message.value = text;
    failed.value = error;
}

async function json(response, errorText) {
    const data = await response.json().catch(() => null);
    if (data?.redirect) {
        const target = window.GameActionRequest.sameOriginUrl(data.redirect);
        if (target) {
            pendingNavigation = null;
            window.location.assign(target.href);
        }
        return null;
    }
    if (!response.ok || !data) {
        throw new Error(Object.values(data?.errors ?? {}).flat()[0] || data?.message || t(errorText));
    }
    return data;
}

async function read(url) {
    const response = await fetch(url, { headers, credentials: 'same-origin', cache: 'no-store', redirect: 'error' });
    const next = await json(response, 'Не удалось загрузить раздел клана.');
    if (!next) return false;
    if (!sections[next.tab] || !next.data) throw new Error(t('Не удалось загрузить раздел клана.'));

    const skillWithTooltip = document.querySelector('[data-tooltip-container="skill_effect_alt"]');
    if (skillWithTooltip) window.showSkillEffectInfo?.(skillWithTooltip, null, 0);
    page.value = next;
    document.title = t('Клан') + ' — ' + next.title;
    stale.value = false;
    return true;
}

async function run(operation) {
    if (busy.value) return;

    busy.value = true;
    try {
        await operation();
    } catch (error) {
        notice(error instanceof TypeError ? t('Не удалось связаться с сервером.') : error.message, true);
    } finally {
        busy.value = false;
        if (pendingNavigation) {
            const { url, push } = pendingNavigation;
            pendingNavigation = null;
            navigate(url, push);
        }
    }
}

function navigate(url, push = true) {
    const target = window.GameActionRequest.sameOriginUrl(url);
    if (!target) return;
    if (busy.value) {
        pendingNavigation = { url: target.href, push };
        return;
    }
    if (target.href === currentUrl && !stale.value) return;

    run(async () => {
        try {
            if (!await read(target.href)) return;
        } catch (error) {
            if (!push && window.location.href === target.href) window.history.replaceState(null, '', currentUrl);
            throw error;
        }

        currentUrl = target.href;
        if (push && window.location.href !== currentUrl) window.history.pushState(null, '', currentUrl);
        notice('');
    });
}

function follow(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[data-clan-navigation]');
    if (!link) return;
    event.preventDefault();
    navigate(link.href);
}

function act(url, body, method = 'POST') {
    if (stale.value) return;

    run(async () => {
        const response = await window.GameActionRequest.request(url, { method, body, headers, refreshWhenIdle: true });
        const data = await json(response, 'Не удалось выполнить действие.');
        if (!data) return;

        notice(data.message);
        stale.value = true;
        await read(currentUrl);
    });
}

function onPopState() {
    navigate(window.location.href, false);
}

onMounted(() => window.addEventListener('popstate', onPopState));
onBeforeUnmount(() => window.removeEventListener('popstate', onPopState));
</script>

<template>
    <div class="clan-view" @click="follow">
        <nav class="clan-nav" :aria-label="t('Клан')">
            <a v-for="tab in tabs" :key="tab.key" :href="tab.url" data-clan-navigation
               :class="page.tab === tab.key ? 'btn_2' : 'btn_1'" :aria-current="page.tab === tab.key ? 'page' : undefined">
                <span>{{ tab.label }}</span>
            </a>
        </nav>
        <p role="status" class="clan-notice" :class="{ redd: failed }">{{ message }}</p>
        <p v-if="stale && !busy" class="clan-notice">
            <a :href="currentUrl || tabs.find(tab => tab.key === page.tab)?.url" data-clan-navigation>{{ t('Обновить') }}</a>
        </p>
        <div class="clan-pane" :class="'clan-pane--' + page.tab" :aria-busy="busy">
            <component :is="sections[page.tab]" :key="page.tab" :page="page.data" :busy="busy || stale" @action="act" @navigate="navigate" />
        </div>
    </div>
</template>
