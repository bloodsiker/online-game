<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({ initialPage: { type: Object, required: true } });
const page = ref(props.initialPage);
const busy = ref(false);
const error = ref('');
let currentUrl = window.location.href;

async function load(url, push = true) {
    if (busy.value) return;
    const target = new URL(url, window.location.href);
    if (target.origin !== window.location.origin) return;

    busy.value = true;
    error.value = '';
    try {
        const response = await fetch(target.href, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            cache: 'no-store',
            redirect: 'error',
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data?.node || !data?.npc) {
            if ([401, 419].includes(response.status)) window.gameSessionGuard?.check();
            throw new Error(data?.message || 'Не удалось загрузить реплику.');
        }
        page.value = data;
        currentUrl = target.href;
        if (push && window.location.href !== target.href) window.history.pushState(null, '', target.href);
        document.title = `${data.npc.name} - ${data.node.title}`;
    } catch (cause) {
        error.value = cause.message || 'Не удалось загрузить реплику.';
        window.parent?.showErrorIframe?.(error.value);
    } finally {
        busy.value = false;
    }
}

function popstate() {
    load(window.location.href, false);
}

function endDialogue() {
    window.location.assign(page.value.npc.url);
}

onMounted(() => window.addEventListener('popstate', popstate));
onBeforeUnmount(() => window.removeEventListener('popstate', popstate));
</script>

<template>
    <div class="npc-dialogue-page" :class="{ 'is-loading': busy }" :aria-busy="busy">
        <table class="npc-dialogue-tabs" border="0" cellspacing="0" cellpadding="0" width="100%">
            <tbody><tr height="21">
                <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21" alt=""></td>
                <td align="center" class="npc-dialogue-tabs__active"><span class="btn_2">{{ page.npc.name }}</span></td>
                <td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21" alt=""></td>
                <td></td>
                <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
                <td align="center" class="npc-dialogue-tabs__return"><a :href="page.npc.url" class="btn_1">{{ page.labels.return }}</a></td>
                <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
            </tr></tbody>
        </table>

        <table cellspacing="0" cellpadding="5" width="100%" height="100%"><tbody><tr><td valign="top">
            <table class="coll" width="100%"><tbody><tr>
                <td valign="top" width="100%">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
                    <tr height="22">
                        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                        <td class="tbl-shp-sml tt" valign="top" align="center"><table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                            <td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td>
                            <td align="center" class="tbl-usi_label-center">{{ page.labels.dialogue }}</td>
                            <td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td>
                        </tr></tbody></table></td>
                        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                    </tr>
                    <tr>
                        <td class="tbl-shp-sides ls">&nbsp;</td>
                        <td class="tbl-usi_bg npc-dialogue-content" valign="top" align="left">
                            <table class="coll w100 p6h p6v" width="100%"><tbody>
                            <tr class="bg_l brd2-all"><td width="1%"><img src="/img/icon/qst_dlg_m.gif" width="46" height="28" alt=""></td><td class="redd2 b fs-13">{{ page.node.title }}</td><td align="right">&nbsp;</td></tr>
                            <tr class="fs-12"><td class="ajustify" colspan="3" style="line-height:1.45" v-html="page.node.description"></td></tr>
                            <tr v-for="(option, index) in page.node.options" :key="option.url" :class="[index % 2 === 0 ? 'bg_l brd2-all' : '', 'fs-12', 'pointer', 'npc-dialogue-option']" role="link" tabindex="0" @click="load(option.url)" @keydown.enter.prevent="load(option.url)" @keydown.space.prevent="load(option.url)">
                                <td width="1%" @click.stop="load(option.url)"><img src="/img/icon/qst_talk.gif" alt=""></td><td class="ajustify" colspan="2" @click.stop="load(option.url)"><b>{{ option.text }}</b></td>
                            </tr>
                            <tr v-if="page.back" :class="[page.node.options.length % 2 === 0 ? 'bg_l brd2-all' : '', 'fs-12', 'pointer', 'npc-dialogue-option']" role="link" tabindex="0" @click="load(page.back.url)" @keydown.enter.prevent="load(page.back.url)" @keydown.space.prevent="load(page.back.url)">
                                <td width="1%" @click.stop="load(page.back.url)"><img src="/img/icon/qst_talk.gif" alt=""></td><td class="ajustify" colspan="2" @click.stop="load(page.back.url)"><b>{{ page.back.text }}</b></td>
                            </tr>
                            <tr :class="[(page.node.options.length + (page.back ? 1 : 0)) % 2 === 0 ? 'bg_l brd2-all' : '', 'fs-12', 'pointer', 'npc-dialogue-option']" role="link" tabindex="0" @click="endDialogue" @keydown.enter.prevent="endDialogue" @keydown.space.prevent="endDialogue">
                                <td width="1%" @click.stop="endDialogue"><img src="/img/icon/qst_talk.gif" alt=""></td><td class="ajustify" colspan="2" @click.stop="endDialogue"><b>{{ page.labels.end }}</b></td>
                            </tr>
                            </tbody></table>
                            <p v-if="error" class="npc-dialogue-error" role="status" aria-live="polite">{{ error }}</p>
                        </td>
                        <td class="tbl-shp-sides rs">&nbsp;</td>
                    </tr>
                    <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                    </tbody></table>
                </td>
                <td width="16"><img src="/img/icon/d.gif" width="16" height="1" alt=""></td>
                <td valign="top" width="202"><table width="240" border="0" cellspacing="0" cellpadding="0"><tbody>
                    <tr height="22"><td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td></tr>
                    <tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg npc-dialogue-portrait" valign="top">
                        <img v-if="page.npc.image" :src="page.npc.image" :alt="page.npc.name" width="190"><br v-if="page.npc.image">
                        <div class="p2v npc-dialogue-description" v-html="page.npc.description"></div>
                    </td><td class="tbl-shp-sides rs">&nbsp;</td></tr>
                    <tr height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
                </tbody></table></td>
            </tr></tbody></table>
        </td></tr></tbody></table>
    </div>
</template>

<style>
body { height:100%; margin:0; color:#000; font-family:Tahoma; font-size:12px; }
a { color:#000; } a:hover { color:#353434; }
table.coll { border-collapse:collapse; border-spacing:0; }
.brd2-all { border:1px solid #DB9F73; }
.bg_l { background-image:url('/img/bg/info/bg_l.gif'); }
.bg_l2 { background-image:url('/img/bg/info/bg_l2.gif'); cursor:pointer; }
.pointer { cursor:pointer; }
.npc-dialogue-option { cursor:pointer; }
.npc-dialogue-option:hover { background-image:url('/img/bg/info/bg_l2.gif'); }
.redd2,.redd2 * { color:#8a0108!important; }
.b { font-weight:bold; }
.fs-12 { font-size:12px; }
.fs-13 { font-size:13px; }
.ajustify,.ajustify * { text-align:justify; }
.p6h>tr>td,.p6h>tbody>tr>td { padding-left:6px; padding-right:6px; }
.p6v>tr>td,.p6v>tbody>tr>td { padding-top:6px; padding-bottom:6px; }
.tbl-usi_label-center { background-image:url('/img/bg/info/tbl-usi_label-center.gif'); background-repeat:repeat-x; height:19px; font-family:Tahoma; font-weight:bold; font-size:11px; color:#FCF5B7; padding:0 10px 3px; }
.npc-dialogue-tabs td { white-space:nowrap; }
.npc-dialogue-tabs__active,.npc-dialogue-tabs__return { background-position:center top; background-repeat:repeat-x; padding:0 2px 6px; }
.npc-dialogue-tabs__active { background-image:url('/img/bg/btn/btn-cent2.gif'); }
.npc-dialogue-tabs__return { background-image:url('/img/bg/btn/btn-cent1.gif'); }
.npc-dialogue-tabs a { text-decoration:none; }
.npc-dialogue-content { padding:6px 4px; }
.npc-dialogue-portrait { padding:4px 0 2px; }
.npc-dialogue-description { padding:4px 6px; }
.npc-dialogue-page.is-loading { cursor:progress; }
.npc-dialogue-page.is-loading .tbl-usi_bg { opacity:.88; }
.npc-dialogue-error { padding:6px; color:#8a0108; }
</style>
