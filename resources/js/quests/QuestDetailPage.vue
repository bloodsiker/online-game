<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = ref(props.initialPage);
const busy = ref(false);
const notice = ref(page.value.message || '');
const completed = ref(false);
const progress = computed(() => page.value.progress);
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

async function read(url, push = true) {
    if (busy.value) return;
    busy.value = true;
    notice.value = '';
    try {
        const target = new URL(url, window.location.href);
        if (target.origin !== window.location.origin) throw new Error('Недопустимый адрес страницы.');
        const response = await fetch(target.href, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin', cache: 'no-store', redirect: 'error',
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data?.quest || !data?.objectives) {
            if ([401, 419].includes(response.status)) window.gameSessionGuard?.check();
            throw new Error(data?.message || 'Не удалось обновить задание.');
        }
        page.value = data;
        completed.value = false;
        if (push && window.location.href !== target.href) window.history.pushState(null, '', target.href);
        document.title = data.quest.title;
    } catch (error) {
        notify(error.message || 'Не удалось обновить задание.');
    } finally {
        busy.value = false;
    }
}

function notify(message) {
    notice.value = message;
    if (message) window.parent?.showErrorIframe?.(message);
}

async function post(url, body) {
    if (busy.value) return;
    busy.value = true;
    notice.value = '';
    try {
        const response = await window.GameActionRequest.request(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body,
            refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            if ([401, 419].includes(response.status)) window.gameSessionGuard?.check();
            throw new Error(Object.values(data?.errors || {}).flat()[0] || data?.message || 'Не удалось выполнить действие.');
        }
        if (data.completed) {
            completed.value = true;
            if (data.stats) window.parent?.sendToFrame?.('character-frame', data.stats);
            if (data.message) {
                if (typeof window.parent?.showErrorIframe === 'function') window.parent.showErrorIframe(data.message);
                else window.alert(data.message);
            }
            window.location.assign(data.nextUrl || page.value.urls.npc);
            return;
        }

        page.value = data.page || data;
        if (data.message) notify(data.message);
    } catch (error) {
        notify(error.message || 'Не удалось выполнить действие.');
    } finally {
        busy.value = false;
    }
}

function takeQuest() {
    const body = new FormData();
    body.set('_token', csrf);
    return post(page.value.urls.take, body);
}

function completeQuest() {
    if (!progress.value) return;
    const body = new FormData();
    body.set('_token', csrf);
    body.set('progress_id', String(progress.value.id));
    body.set('revision', String(progress.value.revision));
    return post(page.value.urls.complete, body);
}

function openReward(reward) {
    if (!reward.itemUrl) return;
    window.open(reward.itemUrl, '', 'width=730,height=800,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}

function popstate() {
    read(window.location.href, false);
}

window.addEventListener('popstate', popstate);
onBeforeUnmount(() => window.removeEventListener('popstate', popstate));
</script>

<template>
    <div class="quest-detail-page" :class="{ 'is-loading': busy }" :aria-busy="busy">
        <table class="quest-detail-tabs" border="0" cellspacing="0" cellpadding="0" width="100%"><tbody><tr height="21">
            <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
            <td align="center" class="quest-detail-tabs__item"><a :href="page.urls.npc" class="btn_1">{{ page.labels.return }}</a></td>
            <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
            <td></td>
            <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
            <td align="center" class="quest-detail-tabs__item"><a :href="page.urls.npc" class="btn_1">{{ page.labels.returnToNpc }}</a></td>
            <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
        </tr></tbody></table>

        <table cellspacing="0" cellpadding="5" width="100%" height="100%"><tbody><tr><td>
            <table class="coll w100" height="100%"><tbody><tr>
                <td valign="top" width="100%">
                    <table class="quest-detail-frame" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr height="22"><td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" valign="top" align="center"><table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22"><td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td><td align="center" class="tbl-usi_label-center">{{ page.labels.questStage }}</td><td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td></tr></tbody></table></td><td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td></tr>
                        <tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg quest-detail-content" valign="top">
                            <table class="coll w100 p6h p6v"><tbody>
                                <tr class="bg_l brd2-all">
                                    <td width="1%"><img :src="page.inProgress && page.canComplete ? '/img/icon/qst_start_m.gif' : page.quest.isMain ? '/img/icon/qst_main_start.gif' : '/img/icon/qst_start.gif'" width="46" height="28" alt=""></td>
                                    <td class="redd2 b fs-13">{{ page.quest.isClan ? `[${page.labels.clan}] ` : '' }}{{ page.quest.title }}</td><td align="right"></td>
                                </tr>
                                <tr v-if="page.quest.isClan && page.inProgress" class="bg_l brd2-all fs-12"><td><img src="/img/icon/qst_goal.png" alt=""></td><td colspan="2"><span class="brown">{{ page.labels.acceptor }}</span> <span class="greenn">{{ page.acceptedBy }}</span><span v-if="!page.isAcceptor" class="redd"> — {{ page.labels.notAcceptor }}</span></td></tr>
                                <tr class="fs-12"><td class="ajustify quest-detail-description" colspan="3" v-html="page.quest.description"></td></tr>
                                <template v-if="page.currentStage">
                                    <tr class="bg_l brd2-all fs-12"><td><img src="/img/icon/qst_goal.png" alt=""></td><td class="b" colspan="2">{{ page.labels.stage }} {{ page.currentStage.order }}{{ page.currentStage.title ? `: ${page.currentStage.title}` : '' }}</td></tr>
                                    <tr v-if="page.currentStage.description" class="fs-12"><td colspan="3" class="quest-detail-description" v-html="page.currentStage.description"></td></tr>
                                    <tr v-if="page.stageMessage" class="bg_l brd2-all fs-12"><td><img src="/img/icon/qst_goal.png" alt=""></td><td colspan="2" v-html="page.stageMessage"></td></tr>
                                </template>
                                <template v-if="page.showObjectives">
                                    <tr v-for="(objective, index) in page.objectives" :key="objective.id" class="bg_l brd2-all fs-12">
                                        <td><img src="/img/icon/qst_goal.png" alt=""></td>
                                        <td class="b" colspan="2"><span class="brown">{{ index ? page.labels.also : page.labels.yourGoal }}</span> <span :class="objective.complete ? 'greenn' : 'redd'">{{ objective.description }}</span><span v-if="page.inProgress && objective.need > 1" :style="{ color: objective.complete ? '#339900' : '#666', fontWeight: 'bold' }"> ({{ objective.done }}/{{ objective.need }})</span><span v-else-if="page.inProgress && objective.complete" class="greenn"> ✔</span><span v-else-if="!page.inProgress && objective.need > 1" class="quest-detail-muted"> ({{ objective.need }} {{ page.labels.pieces }})</span><span v-if="objective.mapName" class="quest-detail-muted"> — {{ objective.mapName }}</span></td>
                                    </tr>
                                </template>
                                <tr v-if="!page.inProgress && page.quest.isClan && !page.canAccept"><td colspan="3" align="center"><span class="quest-detail-empty">{{ page.labels.noActiveClanQuest }}</span></td></tr>
                                <tr v-else-if="!page.inProgress && page.dialogue && !page.showObjectives" class="bg_l brd2-all fs-12 pointer" @click="read(page.dialogue.nextUrl)" @keydown.enter.prevent="read(page.dialogue.nextUrl)" tabindex="0"><td width="1%"><img src="/img/icon/qst_talk.gif" alt=""></td><td class="ajustify" colspan="2"><b>{{ page.dialogue.replyText }}</b></td></tr>
                                <tr v-else-if="!page.inProgress && page.canAccept"><td colspan="3" align="center"><span class="butt1 pointer"><span><input :value="page.labels.take" type="button" class="grnn" :disabled="busy" @click="takeQuest"></span></span></td></tr>
                                <template v-else-if="page.inProgress && page.canComplete && !completed">
                                    <tr v-for="(reward, index) in page.rewards" :key="`${reward.type}-${index}`" class="bg_l brd2-all fs-12"><td><img src="/img/icon/reward_icon_orange.png" alt=""></td><td class="b" colspan="2"><span class="brown">{{ page.labels.reward }}</span><template v-if="reward.type === 'item' && reward.itemId"><span class="greenn">{{ reward.amount > 1 ? `${reward.amount}x ` : '' }}</span><a href="#" class="greenn quest-detail-reward" :style="{ color: reward.rarityColor }" @click.prevent="openReward(reward)">{{ reward.name }}</a></template><span v-else class="greenn">{{ reward.name }}</span></td></tr>
                                    <tr><td colspan="3" align="center"><span class="butt1 pointer"><span><input :value="page.labels.turnIn" type="button" class="grnn" :disabled="busy" @click="completeQuest"></span></span></td></tr>
                                </template>
                                <tr v-else-if="page.inProgress && !completed"><td colspan="3" align="center"><span class="quest-detail-empty">{{ page.labels.inProgress }}</span></td></tr>
                            </tbody></table>
                            <p v-if="notice" class="quest-detail-notice" role="status" aria-live="polite">{{ notice }}</p>
                        </td><td class="tbl-shp-sides rs">&nbsp;</td></tr>
                        <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                    </tbody></table>
                </td>
                <td width="16"><img src="/img/icon/d.gif" width="16" height="1" alt=""></td>
                <td valign="top" width="202"><table width="240" border="0" cellspacing="0" cellpadding="0"><tbody>
                    <tr height="22"><td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" valign="top" align="center"><table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22"><td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td><td align="center" class="tbl-usi_label-center">{{ page.npc.name }}</td><td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td></tr></tbody></table></td><td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td></tr>
                    <tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg quest-detail-npc" valign="top"><img v-if="page.npc.image" :src="page.npc.image" :alt="page.npc.name" width="190" height="171"><br v-if="page.npc.image"><div class="p2v" v-html="page.npc.description"></div></td><td class="tbl-shp-sides rs">&nbsp;</td></tr>
                    <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                </tbody></table></td>
            </tr></tbody></table>
        </td></tr></tbody></table>
    </div>
</template>

<style>
body { height:100%; margin:0; color:#000; font-family:Tahoma; font-size:12px; }
table.coll { border-collapse:collapse; border-spacing:0; }
.brd2-all { border:1px solid #DB9F73; }
.bg_l { background-image:url('/img/bg/info/bg_l.gif'); }
.redd2,.redd2 * { color:#8a0108!important; }
.b { font-weight:bold; }
.fs-12 { font-size:12px; }
.fs-13 { font-size:13px; }
.ajustify,.ajustify * { text-align:justify; }
.p6h>tr>td,.p6h>tbody>tr>td { padding-left:6px; padding-right:6px; }
.p6v>tr>td,.p6v>tbody>tr>td { padding-top:6px; padding-bottom:6px; }
.tbl-usi_label-center { background:url('/img/bg/info/tbl-usi_label-center.gif') repeat-x; height:19px; font-family:Tahoma; font-weight:bold; font-size:11px; color:#FCF5B7; padding:0 10px 3px; }
.quest-detail-tabs > tbody { display:block; }
.quest-detail-tabs > tbody > tr { display:flex; align-items:flex-start; }
.quest-detail-tabs > tbody > tr > td { display:block; flex:0 0 auto; width:auto; white-space:nowrap; }
.quest-detail-tabs > tbody > tr > td:nth-child(1),.quest-detail-tabs > tbody > tr > td:nth-child(3),.quest-detail-tabs > tbody > tr > td:nth-child(5),.quest-detail-tabs > tbody > tr > td:nth-child(7) { flex-basis:19px; width:19px; }
.quest-detail-tabs > tbody > tr > td:nth-child(4) { flex:1 1 auto; }
.quest-detail-tabs img { display:block; }
.quest-detail-tabs__item { box-sizing:border-box; height:21px; background:url('/img/bg/btn/btn-cent1.gif') center top repeat-x; padding:3px 2px 4px; line-height:14px; }
.quest-detail-tabs a { display:block; line-height:14px; text-decoration:none; }
.quest-detail-content { padding:4px 0; }
.quest-detail-description { line-height:1.45; }
.quest-detail-muted { color:#666; }
.quest-detail-empty { color:#888; font-style:italic; }
.quest-detail-notice { margin:6px; padding:6px 9px; border:1px solid #db9f73; background:#fff2d8; color:#704423; }
.quest-detail-npc { padding:4px 0; }
.quest-detail-npc .p2v { padding:2px 0; }
.quest-detail-page.is-loading { cursor:progress; }
.quest-detail-page.is-loading .tbl-usi_bg { opacity:.9; }
.quest-detail-reward { cursor:pointer; }
</style>
