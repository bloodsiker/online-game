<script setup>
import { ref, shallowRef } from 'vue';
import KnowledgeFrame from './KnowledgeFrame.vue';
import KnowledgeItem from './KnowledgeItem.vue';
import StudyDialog from './StudyDialog.vue';
import { studyRequest } from './study-request';

const props = defineProps({
    page: { type: Object, required: true },
});

const { kind, labels, urls, rules, bundle, minimumGain, maximumGain, activeStudy } = props.page;
const isRules = kind === 'rules';
const points = ref(props.page.points ?? 0);
const bundles = ref(props.page.bundles ?? 0);
const manuals = shallowRef(props.page.manuals ?? []);
const message = ref(props.page.initialMessage);
const failure = ref(props.page.initialError);
const pendingManual = ref(null);
const dialog = ref(null);
const initialTab = '/img/bg/btn/btn-left2.gif';
const initialTabEnd = '/img/bg/btn/btn-right2.gif';
const exitTab = '/img/bg/btn/btn-left1.gif';
const exitTabEnd = '/img/bg/btn/btn-right1.gif';
const number = new Intl.NumberFormat(document.documentElement.lang);
const gain = minimumGain === maximumGain ? minimumGain : minimumGain + '–' + maximumGain;
const tabs = [
    { key: 'index', url: urls.index, label: labels.title, width: 130 },
    { key: 'rules', url: urls.rules, label: labels.tab_rules, width: 90 },
];
const ruleList = isRules ? [
    labels.rule_1,
    labels.rule_2,
    rules.gain !== null ? labels.rule_3.replace(':gain', rules.gain) : null,
    labels.rule_4,
    labels.rule_5,
    labels.rule_6,
    labels.rule_7,
    labels.rule_8,
].filter(Boolean) : [];

function updateProgress(result) {
    points.value = result.points;
    bundles.value = result.bundles;
}

async function studyManual(manual) {
    if (pendingManual.value !== null || manual.studied || !manual.owned || points.value < manual.required) return;
    pendingManual.value = manual.id;
    try {
        const result = await studyRequest(manual.studyUrl, labels.network_error);
        const states = new Map(result.manuals.map(entry => [entry.id, entry]));
        manuals.value = manuals.value.map(entry => ({ ...entry, ...states.get(entry.id) }));
        message.value = result.message;
        failure.value = false;
    } catch (error) {
        message.value = error.message || labels.network_error;
        failure.value = true;
    } finally {
        pendingManual.value = null;
    }
}
</script>

<template>
    <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
        <tbody>
            <tr height="22">
                <td width="20" class="tbl-shp-sml lt"><b></b></td>
                <td class="tbl-shp-sml tt">
                    <table width="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
                        <tbody><tr height="21">
                            <template v-for="tab in tabs" :key="tab.key">
                                <td width="19"><img :src="kind === tab.key ? initialTab : exitTab" width="19" height="21" alt=""></td>
                                <td :width="tab.width" align="center" :class="kind === tab.key ? 'knowledge-tab-current' : 'knowledge-tab-exit'"><a :href="tab.url" :class="kind === tab.key ? 'btn_2' : 'btn_1'">{{ tab.label }}</a></td>
                                <td width="19"><img :src="kind === tab.key ? initialTabEnd : exitTabEnd" width="19" height="21" alt=""></td>
                            </template>
                            <td></td>
                            <td width="19"><img :src="exitTab" width="19" height="21" alt=""></td>
                            <td width="2%" align="center" class="knowledge-tab-exit"><a :href="urls.exit" class="btn_1">{{ labels.exit }}</a></td>
                            <td width="19"><img :src="exitTabEnd" width="19" height="21" alt=""></td>
                        </tr></tbody>
                    </table>
                </td>
                <td width="20" class="tbl-shp-sml rt"><b></b></td>
            </tr>
            <tr>
                <td class="tbl-shp-sides ls">&nbsp;</td>
                <td class="tbl-usi_bg knowledge-body" valign="top">
                    <KnowledgeFrame v-if="isRules" variant="inset">
                        <div class="knowledge-rules">
                            <div class="knowledge-rules__title">{{ labels.rules_title }}</div>
                            <ol>
                                <li v-for="rule in ruleList" :key="rule">{{ rule }}</li>
                            </ol>
                        </div>
                    </KnowledgeFrame>
                    <template v-else>
                    <table class="coll brd2-all bg_l p10h p2v knowledge-summary" width="100%">
                        <tbody><tr>
                            <td align="left"><b>{{ labels.npc_name }}</b></td>
                            <td align="right" style="color:#955c4a;">
                                <b>{{ labels.points_short }}:</b> <b class="redd" data-knowledge-points>{{ number.format(points) }}</b>
                                <template v-if="bundle">
                                    &nbsp;&nbsp;<b>{{ labels.bundles_short }}:</b> <b class="redd" data-knowledge-bundles>{{ bundles }}</b>
                                </template>
                            </td>
                        </tr></tbody>
                    </table>

                    <div class="knowledge-message" role="status">
                        <div v-if="message" class="message" :class="{ ok: !failure }">{{ message }}</div>
                    </div>

                    <KnowledgeFrame variant="inner">
                        <div class="knowledge-hint">{{ labels.explain }}</div>
                        <div class="knowledge-section">{{ labels.analyze_title }}</div>
                        <KnowledgeFrame v-if="bundle">
                            <div class="knowledge-card__title" :style="{ color: bundle.color }">{{ bundle.name }}</div>
                            <div class="knowledge-card__row">
                                <KnowledgeItem :item="bundle">
                                    <span class="knowledge-card__count">×{{ bundles }}</span>
                                </KnowledgeItem>
                                <span class="knowledge-card__symbol" aria-hidden="true">→</span>
                                <div class="knowledge-card__text">
                                    <div>{{ labels.analyze_hint }}</div>
                                    <div>{{ labels.gain_per_success }}: <b>{{ gain }}</b></div>
                                </div>
                                <div class="knowledge-card__action">
                                    <span class="butt1 pointer" :class="{ disabled: !bundles && !dialog?.running }"><span>
                                        <input type="button" class="grnn" :value="labels.analyze_button"
                                               :disabled="!bundles && !dialog?.running" @click="dialog.open()">
                                    </span></span>
                                    <span v-if="!bundles" class="req-fail">{{ labels.no_bundles }}</span>
                                </div>
                            </div>
                        </KnowledgeFrame>
                        <div v-else class="empty-list"><b>{{ labels.no_bundle_config }}</b></div>

                        <div class="knowledge-section">{{ labels.manuals_title }}</div>
                        <div class="knowledge-hint">{{ labels.manuals_hint }}</div>
                        <KnowledgeFrame v-for="manual in manuals" :key="manual.id">
                            <div class="knowledge-card__title" :style="{ color: manual.book?.color }">{{ manual.book?.name ?? labels.boss_manual_type }}</div>
                            <div class="knowledge-card__row">
                                <KnowledgeItem v-if="manual.book" :item="manual.book" />
                                <span class="knowledge-card__symbol" aria-hidden="true">→</span>
                                <KnowledgeItem v-if="manual.part" :item="manual.part" />
                                <div class="knowledge-card__text">
                                    <div>
                                        {{ labels.boss }}:
                                        <a v-if="manual.monster" :href="manual.monster.url" target="_blank" rel="noopener">
                                            <b>{{ manual.monster.name }}</b> [{{ manual.monster.level }}]
                                        </a>
                                        <b v-else>—</b>
                                    </div>
                                    <div v-if="manual.part">
                                        {{ labels.boss_part }}: <b :style="{ color: manual.part.color }">{{ manual.part.name }}</b>
                                    </div>
                                    <div class="knowledge-card__desc">{{ labels.manual_effect }}</div>
                                </div>
                                <div class="knowledge-card__reqs">
                                    <div class="knowledge-card__reqs-title">{{ labels.requirements }}</div>
                                    <div class="knowledge-card__req">
                                        <span>{{ labels.points_short }}</span>
                                        <span :class="points >= manual.required ? 'req-ok' : 'req-fail'">{{ number.format(points) }} / {{ number.format(manual.required) }}</span>
                                    </div>
                                    <div class="knowledge-card__req">
                                        <span>{{ labels.manual_in_backpack }}</span>
                                        <span :class="manual.owned || manual.studied ? 'req-ok' : 'req-fail'">{{ manual.owned || manual.studied ? labels.yes : labels.no }}</span>
                                    </div>
                                </div>
                                <div class="knowledge-card__action">
                                    <span v-if="manual.studied" class="knowledge-card__done">{{ labels.studied }}</span>
                                    <template v-else>
                                        <form method="post" :action="manual.studyUrl" :aria-busy="pendingManual === manual.id"
                                              @submit.prevent="studyManual(manual)">
                                            <span class="butt1 pointer" :class="{ disabled: !manual.owned || points < manual.required }"><span>
                                                <input type="submit" class="grnn" :value="labels.study"
                                                       :disabled="!manual.owned || points < manual.required || pendingManual !== null">
                                            </span></span>
                                        </form>
                                        <span v-if="!manual.owned" class="req-fail">{{ labels.not_owned }}</span>
                                    </template>
                                </div>
                            </div>
                        </KnowledgeFrame>
                        <div v-if="!manuals.length" class="empty-list"><b>{{ labels.no_manuals }}</b></div>
                    </KnowledgeFrame>
                    </template>
                </td>
                <td class="tbl-shp-sides rs">&nbsp;</td>
            </tr>
            <tr height="18">
                <td width="20" class="tbl-shp-sml lb"><b></b></td>
                <td class="tbl-shp-sml bb">&nbsp;</td>
                <td width="20" class="tbl-shp-sml rb"><b></b></td>
            </tr>
        </tbody>
    </table>
    <StudyDialog v-if="bundle" ref="dialog" :bundle="bundle" :labels="labels" :urls="urls" :bundles="bundles"
                 :initial-study="activeStudy" @progress="updateProgress" />
</template>
