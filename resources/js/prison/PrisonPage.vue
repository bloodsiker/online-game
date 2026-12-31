<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { everySecond } from '../shared/timers.js';
import GameFrame from '../shared/GameFrame.vue';
import PrisonInset from './PrisonInset.vue';
import { money, t } from '../shop/display.js';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = props.initialPage;
const detention = page.detention;
const elapsedSinceLoad = performance.now();
const now = ref(page.serverTime);
const busy = ref(false);
const message = ref(page.message || '');
let clock;

onMounted(() => {
    if (detention?.releaseAt) {
        clock = everySecond(() => {
            now.value = page.serverTime + Math.floor((performance.now() - elapsedSinceLoad) / 1000);
        });
    }
});
onBeforeUnmount(() => clock?.());

const remaining = computed(() => Math.max(0, (detention?.releaseAt ?? 0) - now.value));
const totalSeconds = detention?.releaseAt ? Math.max(1, detention.releaseAt - detention.startsAt) : 1;
const fineMoney = computed(() => {
    const fine = detention?.money ?? 0;
    return Math.min(fine, Math.ceil(fine * remaining.value / totalSeconds));
});
const fineDiamond = computed(() => {
    const fine = detention?.diamond ?? 0;
    return Math.min(fine, Math.ceil(fine * remaining.value / totalSeconds * 100) / 100);
});

async function buyOut() {
    if (busy.value) return;
    busy.value = true;
    message.value = '';
    const fallback = t('Не удалось выкупить свободу.');
    try {
        const response = await window.GameActionRequest.request(page.buyoutUrl, {
            method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        const target = data?.nextUrl && window.GameActionRequest.sameOriginUrl(data.nextUrl);
        if (!response.ok || !target) throw new Error(Object.values(data?.errors || {}).flat()[0] || data?.message || fallback);
        window.location.assign(target.href);
    } catch (error) {
        message.value = error.message || fallback;
        busy.value = false;
    }
}

function openInfo(event, size) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', size + ',resizable=yes,scrollbars=yes');
}
</script>

<template>
    <div class="prison-layout" :aria-busy="busy">
        <main class="prison-main">
            <GameFrame :title="t('Заключённые')">
                <div class="prison-content">
                    <PrisonInset v-if="message"><div role="status">{{ message }}</div></PrisonInset>
                    <p class="prison-intro">{{ t('Здесь содержатся игроки, отбывающие назначенное наказание.') }}</p>
                    <PrisonInset v-if="detention">
                        <template v-if="!detention.releaseAt">{{ t('Вы отбываете бессрочное наказание. Освободить вас может только администрация.') }}</template>
                        <template v-else-if="remaining">
                            {{ t('Вы отбываете наказание до') }} <b class="prison-release">{{ detention.label }}</b>.
                        </template>
                        <template v-if="!detention.releaseAt || remaining">{{ t('До освобождения перемещение и игровые действия недоступны.') }}</template>
                        <a v-else :href="page.locationUrl">{{ t('Срок заключения завершился. Вернуться в локацию') }}</a>
                    </PrisonInset>
                    <PrisonInset v-if="fineMoney > 0 || fineDiamond > 0">
                        <div>{{ t('Вы можете выкупиться. Сумма уменьшается по мере отбытия срока:') }}</div>
                        <div class="prison-price">
                            <b v-if="fineMoney > 0"><img src="/img/icon/m_game.gif" :alt="t('Монеты')"> {{ money(fineMoney) }}</b>
                            <b v-if="fineDiamond > 0"><img src="/img/icon/m_dmd.gif" :alt="t('Бриллианты')"> {{ money(fineDiamond.toFixed(2)) }}</b>
                        </div>
                        <form method="post" :action="page.buyoutUrl" @submit.prevent="buyOut">
                            <span class="butt1 pointer"><span><input type="submit" class="grnn" :value="t('Выкупиться')" :disabled="busy"></span></span>
                        </form>
                    </PrisonInset>
                    <PrisonInset v-if="!page.detainees.length">{{ t('Сейчас в Темнице никого нет.') }}</PrisonInset>
                    <div v-else class="prison-table-wrap" tabindex="0" role="region" :aria-label="t('Заключённые')">
                        <table class="prison-table" cellspacing="0" cellpadding="0">
                            <thead><tr><th scope="col">{{ t('Персонаж') }}</th><th scope="col">{{ t('Наказание') }}</th><th scope="col">{{ t('Освобождение') }}</th></tr></thead>
                            <tbody><tr v-for="row in page.detainees" :key="row.id">
                                <td>
                                    <a v-if="row.clan" :href="row.clan.url" :title="row.clan.name" target="_blank" rel="noopener"
                                       @click="openInfo($event, 'width=730,height=700')"><img :src="row.clan.icon" :alt="row.clan.name" width="13" height="13"></a>
                                    <b>{{ row.name }}</b><span v-if="row.level != null"> [{{ row.level }}]</span>
                                    <a v-if="row.infoUrl" :href="row.infoUrl" target="_blank" rel="noopener"
                                       :title="t('Информация о персонаже')" @click="openInfo($event, 'width=930,height=800')">
                                        <img src="/main/images/player_info.gif" width="10" height="10" :alt="t('Информация о персонаже')">
                                    </a>
                                </td>
                                <td>{{ row.reason }}</td>
                                <td class="prison-release">{{ t(row.release) }}</td>
                            </tr></tbody>
                        </table>
                    </div>
                </div>
            </GameFrame>
        </main>
        <aside class="prison-side">
            <GameFrame :title="page.name">
                <img class="prison-art" :src="page.image" :alt="page.name">
                <div v-if="page.description" class="prison-description">{{ page.description }}</div>
            </GameFrame>
        </aside>
    </div>
</template>

<style>
.prison-layout { display:flex; align-items:flex-start; gap:16px; margin:8px; color:#461c0b; font:11px Tahoma,sans-serif; }
.prison-main { flex:1 1 auto; min-width:0; }
.prison-side { flex:0 0 240px; width:240px; }
.prison-content { padding:8px 10px; }
.prison-intro { margin:0 0 10px; text-align:center; }
.prison-price { display:flex; justify-content:center; gap:8px; margin:7px 0; }
.prison-price img { width:11px; height:11px; }
.prison-layout img { vertical-align:middle; }
.prison-table-wrap { overflow:auto; }
.prison-table { width:100%; border-collapse:collapse; }
.prison-table th, .prison-table td { padding:6px 8px; border:1px solid #db9f73; text-align:left; }
.prison-table th { background:#f3d6b7 url('/img/bg/info/bg_l.gif') repeat; }
.prison-release { white-space:nowrap; color:#8b1e16; font-weight:bold; }
.prison-art { display:block; width:197px; max-width:100%; margin:4px auto; }
.prison-description { padding:4px 6px; white-space:pre-line; }
@media (max-width:600px) {
    .prison-layout { flex-direction:column; }
    .prison-main, .prison-side { flex:0 0 auto; width:100%; }
    .prison-side { max-width:240px; }
}
</style>
