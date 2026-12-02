<script setup>
import { ref } from 'vue';
import NpcActionButton from './NpcActionButton.vue';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = ref(props.initialPage);
const busy = ref(false);
const notice = ref(page.value.message || '');
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

function notify(message) {
    notice.value = message || '';
    if (message) window.parent?.showErrorIframe?.(message);
}

async function refresh() {
    const response = await fetch(window.location.href, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin', cache: 'no-store', redirect: 'error',
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data?.npc) throw new Error(data?.message || 'Не удалось обновить страницу NPC.');
    page.value = data;
}

async function complete(quest) {
    if (busy.value || !quest.progress) return;
    busy.value = true;
    notify('');
    try {
        const body = new FormData();
        body.set('_token', csrf);
        body.set('npc', String(page.value.npc.id));
        body.set('progress_id', String(quest.progress.id));
        body.set('revision', String(quest.progress.revision));
        const response = await window.GameActionRequest.request(quest.progress.completeUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body,
            refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            if ([401, 419].includes(response.status)) window.gameSessionGuard?.check();
            throw new Error(Object.values(data?.errors || {}).flat()[0] || data?.message || 'Не удалось сдать квест.');
        }
        if (data.stats) window.parent?.sendToFrame?.('character-frame', data.stats);
        await refresh();
        notify(data.message || 'Квест выполнен! Награда получена.');
    } catch (error) {
        notify(error.message || 'Не удалось сдать квест.');
    } finally {
        busy.value = false;
    }
}

function declineUrl(url) {
    return url;
}

function navigateRow(event, url) {
    if (event.target.closest('a, button, input, form')) return;
    window.location.assign(url);
}

function activateRow(event, url) {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    event.preventDefault();
    window.location.assign(url);
}
</script>

<template>
    <div class="npc-page" :class="{ 'is-loading': busy }" :aria-busy="busy">
        <table class="npc-top-tabs" border="0" cellspacing="0" cellpadding="0" width="100%"><tbody><tr height="21">
            <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21" alt=""></td><td align="center" class="npc-top-tabs__active"><span class="btn_2">{{ page.labels.quests }}</span></td><td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21" alt=""></td>
            <td class="npc-top-tabs__spacer"></td>
            <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td><td align="center" class="npc-top-tabs__return"><a :href="page.returnUrl" class="btn_1">{{ page.labels.return }}</a></td><td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
        </tr></tbody></table>

        <table class="coll w100" cellspacing="0" cellpadding="5"><tbody><tr><td>
            <table class="npc-page-layout" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr>
                <td valign="top" width="100%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                    <tr height="22"><td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" valign="top" align="center"><table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22"><td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td><td align="center" class="tbl-usi_label-center">{{ page.labels.quests }}</td><td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td></tr></tbody></table></td><td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td></tr>
                    <tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg npc-page-content" valign="top"><table class="coll w100 p6h p2v brd2-all"><tbody>
                        <tr v-if="page.tradePost" class="bg_l npc-action-row"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_store.gif" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">Вольный торг: {{ page.tradePost.name }}</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="page.tradePost.url" :label="page.labels.next" /></td></tr>
                        <tr v-if="page.dialogue" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, page.dialogue.url)" @keydown="activateRow($event, page.dialogue.url)"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_dlg_m.gif" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">{{ page.dialogue.title }}</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="page.dialogue.url" :label="page.labels.talk" :width="90" /></td></tr>
                        <tr v-for="structure in page.structures" :key="structure.url" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, structure.url)" @keydown="activateRow($event, structure.url)"><td class="brd2-top brd2-bt" width="1%"><img :src="structure.icon" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">{{ structure.title }}</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="structure.url" :label="page.labels.next" /></td></tr>
                        <tr v-for="shop in page.reputationShops" :key="shop.url" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, shop.url)" @keydown="activateRow($event, shop.url)"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_store.gif" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">Магазин репутации «{{ shop.name }}»</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="shop.url" :label="page.labels.next" /></td></tr>
                        <tr v-if="page.actions.clanRegistrar" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, page.actions.clanRegistrar.url)" @keydown="activateRow($event, page.actions.clanRegistrar.url)"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_dlg_m.gif" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">{{ page.actions.clanRegistrar.title }}</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="page.actions.clanRegistrar.url" :label="page.labels.talk" :width="90" /></td></tr>
                        <tr v-for="action in [page.actions.secretKnowledge, page.actions.festival].filter(Boolean)" :key="action.url" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, action.url)" @keydown="activateRow($event, action.url)"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_dlg_m.gif" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt">{{ action.title }}</td><td class="brd2-top brd2-bt" align="right"><NpcActionButton :href="action.url" :label="action.button" :width="80" /></td></tr>

                        <tr v-for="quest in page.availableQuests" :key="quest.id" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, quest.url)" @keydown="activateRow($event, quest.url)"><td class="brd2-top brd2-bt" width="1%"><img :src="quest.isMain ? '/img/icon/qst_main_start.gif' : '/img/icon/qst_start.gif'" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt"><a :href="quest.url" class="npc-quest-link">{{ quest.isClan ? `[${page.labels.clan}] ` : '' }}<b v-if="quest.isFeat" class="npc-feat">⚔ Подвиг: </b>{{ quest.title }}</a></td><td class="brd2-top brd2-bt npc-action-buttons" align="right"><NpcActionButton :href="quest.url" :label="page.labels.take" /><form v-if="quest.declineUrl" method="post" :action="declineUrl(quest.declineUrl)" class="npc-inline-form"><input type="hidden" name="_token" :value="csrf"><input type="hidden" name="npc" :value="page.npc.id"><NpcActionButton :label="page.labels.decline" type="submit" /></form></td></tr>

                        <tr v-for="cooldown in page.cooldowns" :key="cooldown.title + cooldown.diff" class="bg_l npc-cooldown-row"><td class="brd2-top brd2-bt" width="1%"><img src="/img/icon/qst_start.gif" width="46" height="28" alt="" style="opacity:.45"></td><td class="brd2-top brd2-bt">{{ cooldown.title }}<br><small>{{ page.labels.repeatAfter }} {{ cooldown.diff }}</small></td><td class="brd2-top brd2-bt" align="right">{{ page.labels.unavailable }}</td></tr>

                        <tr v-for="quest in page.questsInProgress" :key="quest.id" class="bg_l npc-action-row" role="link" tabindex="0" @click="navigateRow($event, quest.url)" @keydown="activateRow($event, quest.url)"><td class="brd2-top brd2-bt" width="1%"><img :src="quest.canComplete ? '/img/icon/qst_start_m.gif' : '/img/icon/qst_start_ro.gif'" width="46" height="28" alt=""></td><td class="brd2-top brd2-bt"><a :href="quest.url" class="npc-quest-link">{{ quest.isClan ? `[${page.labels.clan}] ` : '' }}{{ quest.title }}</a><template v-if="quest.stage"><br><small class="npc-stage">{{ page.labels.stage }} {{ quest.stage.order }}{{ quest.stage.title ? `: ${quest.stage.title}` : '' }}</small></template><template v-for="objective in quest.objectives" :key="objective.description"><br><small class="npc-objective">{{ objective.description }} — {{ objective.done }}/{{ objective.need }}</small></template></td><td class="brd2-top brd2-bt" align="right"><form v-if="quest.canComplete && quest.progress" class="npc-inline-form" @submit.prevent="complete(quest)"><NpcActionButton :label="page.labels.turnIn" type="submit" :disabled="busy" /></form><span v-else class="npc-in-progress">{{ page.labels.inProgress }}</span></td></tr>

                        <tr v-if="!page.hasRows" class="bg_l"><td class="brd2-top brd2-bt" colspan="3" align="center" style="padding:10px;color:#7a1c00;font-weight:bold">{{ page.labels.noQuests }}</td></tr>
                    </tbody></table><p v-if="notice" class="npc-page-notice" role="status" aria-live="polite">{{ notice }}</p></td><td class="tbl-shp-sides rs">&nbsp;</td></tr>
                    <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                    </tbody></table>
                </td>
                <td width="16"><img src="/img/icon/d.gif" width="16" height="1" alt=""></td>
                <td valign="top" width="202"><table width="240" border="0" cellspacing="0" cellpadding="0"><tbody>
                    <tr height="22"><td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" valign="top" align="center"><table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22"><td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td><td align="center" class="tbl-usi_label-center">{{ page.npc.name }}</td><td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td></tr></tbody></table></td><td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td></tr>
                    <tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg npc-page-portrait" valign="top"><img v-if="page.npc.image" :src="page.npc.image" :alt="page.npc.name" width="197"><br v-if="page.npc.image"><div class="p2v" v-html="page.npc.description"></div></td><td class="tbl-shp-sides rs">&nbsp;</td></tr>
                    <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                </tbody></table></td>
            </tr></tbody></table>
        </td></tr></tbody></table>
    </div>
</template>

<style>
body { margin:0; font-family:Tahoma,Geneva,sans-serif; font-size:11px; }
table.coll { border-collapse:collapse; border-spacing:0; }
.bg_l { background-image:url('/img/bg/info/bg_l.gif'); }
.brd2-all { border:1px solid #db9f73; }
.tbl-usi_label-center { background:url('/img/bg/info/tbl-usi_label-center.gif') repeat-x; height:19px; font:bold 11px Tahoma; color:#fcf5b7; padding:0 10px 3px; }
.tbl-shp-sml { background:url('/img/bg/tbl-shp-sml.png') no-repeat; font-size:0; }
.tbl-shp-sml.lt { background-position:0 0; height:22px; }.tbl-shp-sml.tt { background-position:center -50px; background-repeat:repeat-x; height:22px; }.tbl-shp-sml.rt { background-position:0 -25px; }
.tbl-shp-sml.lb { background-position:0 -75px; }.tbl-shp-sml.bb { background-position:center -125px; background-repeat:repeat-x; height:18px; }.tbl-shp-sml.rb { background-position:0 -100px; }
.tbl-shp-sides { background:url('/img/bg/tbl-shp-sides.png') no-repeat; font-size:0; }.tbl-shp-sides.ls { background-position:left top; background-repeat:repeat-y; }.tbl-shp-sides.rs { background-position:right top; background-repeat:repeat-y; }
.tbl-usi_bg { background:url('/img/bg/tbl-usi_bg.gif') repeat; }
.npc-top-tabs > tbody { display:block; }.npc-top-tabs > tbody > tr { display:flex; align-items:flex-start; }.npc-top-tabs > tbody > tr > td { display:block; flex:0 0 auto; width:auto; white-space:nowrap; }.npc-top-tabs__spacer { flex:1 1 auto!important; }.npc-top-tabs__active,.npc-top-tabs__return { height:21px; box-sizing:border-box; padding:3px 2px 4px; line-height:14px; background-position:center top; background-repeat:repeat-x; }.npc-top-tabs__active { background-image:url('/img/bg/btn/btn-cent2.gif'); }.npc-top-tabs__return { background-image:url('/img/bg/btn/btn-cent1.gif'); }.npc-top-tabs a { display:block; line-height:14px; text-decoration:none; }
.npc-page-content { padding:4px 0; }.npc-action-row { cursor:pointer; }.npc-action-row:hover { background-image:url('/img/bg/info/bg_l2.gif'); }.npc-action-row td { padding-top:3px; padding-bottom:3px; }.npc-inline-form { display:inline; margin:0; }.npc-quest-link { color:inherit; text-decoration:none; }.npc-quest-link:hover { text-decoration:underline; }.npc-feat { color:#7a4e00; }.npc-stage { color:#461c0b; font-weight:bold; }.npc-objective { color:#555; }.npc-in-progress,.npc-cooldown-row { color:#888; }.npc-cooldown-row small { color:#999; }.npc-page-portrait { padding:4px 0; }.npc-page-portrait .p2v { padding:2px 0; }.npc-page-notice { margin:6px; padding:6px; border:1px solid #db9f73; background:#fff2d8; color:#704423; }.npc-page.is-loading { cursor:progress; }.npc-page.is-loading .tbl-usi_bg { opacity:.9; }
</style>
