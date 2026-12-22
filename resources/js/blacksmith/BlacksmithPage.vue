<script setup>
import { onMounted, ref } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import GameTabs from '../shared/GameTabs.vue';
import GameFrame from '../shared/GameFrame.vue';
import GameModal from '../shared/GameModal.vue';
import SmithUpgrade from './SmithUpgrade.vue';
import SmithTransfer from './SmithTransfer.vue';
import SmithSockets from './SmithSockets.vue';
import SmithElements from './SmithElements.vue';
import SmithCards from './SmithCards.vue';
import SmithCraft from './SmithCraft.vue';
import { money, t } from '../shop/display.js';
const props = defineProps({ initialPage: Object, initialMessage: String, initialUpgradeSuccess: Boolean, initialBreakSuccess: Boolean, initialTransferSuccess: Boolean, initialRaritySuccess: Boolean });
let animate;
const working = ref(false);
const modalMessage = ref('');
function showUpgradeResult(result) {
    if (typeof window.parent.showErrorIframe === 'function') window.parent.showErrorIframe(result);
    else modalMessage.value = result;
}
const { page, busy, stale, message, failed, notice, follow, mutate, refresh } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.tabs) && value.actions,
    fallback: t('Не удалось обновить кузню.'),
    async result(data) {
        if (animate) await animate(data);
        if (['upgrade', 'break'].includes(page.value.kind) && data.message && (data.success || page.value.kind === 'break') || ['upgrade-transfer', 'rarity-upgrade', 'gems', 'runes', 'elements'].includes(page.value.kind) && data.message) {
            showUpgradeResult(data.message);
            data.message = '';
        }
    },
    applied(data) { window.parent.sendToFrame?.('character-frame', { money: data.money, diamond: data.diamonds, ...data.hpMp }, window.location.origin); },
});
if ((props.initialPage.kind === 'upgrade' && props.initialUpgradeSuccess || props.initialPage.kind === 'break' && props.initialBreakSuccess || props.initialPage.kind === 'upgrade-transfer' && props.initialTransferSuccess || props.initialPage.kind === 'rarity-upgrade' && props.initialRaritySuccess) && props.initialMessage) {
    onMounted(() => showUpgradeResult(props.initialMessage));
} else {
    notice(props.initialMessage);
}
async function act(url, values = {}, animation) {
    if (busy.value || stale.value || working.value) return;
    animate = animation;
    const body = new URLSearchParams();
    for (const [key, value] of Object.entries(values)) {
        if (value == null) continue;
        if (Array.isArray(value)) value.forEach(entry => body.append(`${key}[]`, String(entry)));
        else body.set(key, String(value));
    }
    try { await mutate(url, body); } finally { animate = null; }
}
function navigate(event, url) { if (!working.value) follow(event, url); else event.preventDefault(); }
</script>
<template><div class="blacksmith-page" :class="`blacksmith--${page.kind}`" :aria-busy="busy || working">
    <GameFrame><template #header><GameTabs :tabs="page.tabs" :active="page.kind" :exit="page.exit" @follow="navigate" /></template>
        <table class="coll brd2-all bg_l p10h p2v" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:10px"><tbody><tr><td align="left"><b>{{ t('Кузня:') }}</b> {{ page.title }}</td><td align="right" style="color:#955c4a"><b>{{ t('Монеты:') }}</b> <b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(page.money) }}</b>&nbsp;&nbsp;<b>{{ t('Бриллианты:') }}</b> <b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" alt=""> {{ money(page.diamonds) }}</b></td></tr></tbody></table>
        <div v-if="message || (stale && !busy)" class="message" :class="{ error: failed, success: !failed }" role="status">{{ message }} <button v-if="stale && !busy" type="button" @click="refresh">{{ t('Обновить') }}</button></div>
        <SmithUpgrade v-if="page.kind === 'upgrade'" :page="page" :blocked="busy || stale" @act="act" @working="working = $event" />
        <SmithTransfer v-else-if="page.kind === 'upgrade-transfer'" :page="page" :blocked="busy || stale" @act="act" />
        <SmithSockets v-else-if="['gems', 'runes'].includes(page.kind)" :key="page.kind" :page="page" :blocked="busy || stale" @act="act" />
        <SmithElements v-else-if="page.kind === 'elements'" :page="page" :blocked="busy || stale" @act="act" />
        <SmithCraft v-else-if="page.kind === 'kraft'" :page="page" :blocked="busy || stale" @act="act" @follow="navigate" />
        <SmithCards v-else :page="page" :blocked="busy || stale" @act="act" />
    </GameFrame>
    <GameModal v-if="modalMessage" :title="t('Сообщение')" @close="modalMessage = ''">
        {{ modalMessage }}
    </GameModal>
</div></template>
