<script setup>
import { computed } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import { t as translate, money } from '../shop/display.js';
import InsetFrame from './InsetFrame.vue';
import FestivalTabs from './FestivalTabs.vue';
import StoneRows from './StoneRows.vue';
const props = defineProps({ initialPage: Object, initialMessage: String, initialError: Boolean });
const { page, busy, stale, message, failed, notice, follow, mutate } = useGamePage(props.initialPage, {
    valid: value => ['index', 'rules'].includes(value?.kind) && Array.isArray(value.rates),
    fallback: translate('Не удалось обновить страницу.'),
    result(data) {
        data.success = data.ok;
        if (data.modal && typeof window.parent.openGameMessageModal === 'function') {
            window.parent.openGameMessageModal({ title: translate('Сообщение'), message: data.modal, itemImage: data.modal_image });
            data.message = '';
        } else if (data.modal && typeof window.parent.showErrorIframe === 'function') {
            window.parent.showErrorIframe(data.modal);
            data.message = '';
        }
    },
});
notice(props.initialMessage, props.initialError);
const isCollection = computed(() => page.value.phase === 'collection');
function t(key, params = {}) {
    let value = key.startsWith('festival.') ? page.value.labels[key.slice(9)] ?? key : translate(key);
    for (const [name, replacement] of Object.entries(params)) value = value.split(':'+name).join(String(replacement));
    return value;
}
function act(url, values = {}) {
    if (!busy.value && !stale.value) return mutate(url, new URLSearchParams(values));
}
function openShop() { window.location.href = page.value.shopUrl; }
</script>
<template>


<table class="festival-page" width="100%" border="0" cellspacing="0" cellpadding="0">
    <tbody>
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="left">
            <FestivalTabs :page="page" :t="t" @follow="follow" />
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" style="padding:8px 10px; text-align:center;">
            <div id="festival-content">
<template v-if="page.kind === 'rules'">            <InsetFrame class="quest-frame">
                <div class="active-quest festival-rules">
                    <div class="quest-title">{{ t('festival.rules_title') }}</div>
                    <ol>
                        <li>{{ t('festival.rule_1') }}</li>
                        <li>{{ t('festival.rule_2') }}</li>
                        <li>{{ t('festival.rule_3') }}
                            <template v-for="(rate,index) in page.rates" :key="rate.id"><b>{{ rate.name }}</b> — {{ rate.points }}{{ index < page.rates.length-1 ? ', ' : '.' }}</template>
                        </li>
                        <li>{{ t('festival.rule_4') }}</li>
                        <li>{{ t('festival.rule_5') }}</li>
                        <li>{{ t('festival.rule_6') }}</li>
                        <li>{{ t('festival.rule_7') }}</li>
                    </ol>
                </div>
            </InsetFrame>
</template><template v-else>            <table class="coll brd2-all bg_l p10h p2v knowledge-summary" width="100%">
                <tbody><tr>
                    <td align="left"><b>{{ t('festival.npc_name') }}</b></td>
                    <td align="right" style="color:#955c4a;">
                        <template v-if="page.participant">
                            <b>{{ t('festival.your_side') }}:</b> <b class="redd">{{ t('festival.side_'+page.participant.side) }}</b>
                            &nbsp;&nbsp;<b>{{ t('festival.your_points') }}:</b> <b class="redd">{{ money(page.participant.points) }}</b>
                        </template>
                        <template v-if="page.coin">
                            &nbsp;&nbsp;<b>{{ page.coin.name }}:</b> <b class="redd">{{ money(page.coinCount) }}</b>
                        </template>
                    </td>
                </tr></tbody>
            </table>

            <div v-if="message" class="message" :class="{ ok: !failed }" role="status">{{ message }}</div>

            <InsetFrame class="quest-frame">
                <div class="active-quest festival-lore">
                    <div class="quest-title"><span class="lore-orn">✦</span> {{ t('festival.lore_title') }} <span class="lore-orn">✦</span></div>
                    <p>{{ t('festival.lore_1') }}</p>
                    <p>{{ t('festival.lore_2') }}</p>
                    <p>{{ t('festival.lore_3') }}</p>
                    <div class="lore-sign">— {{ t('festival.npc_name') }}</div>
                </div>
            </InsetFrame>

            <template v-if="!page.configured">
                <div class="empty-list"><b>{{ t('festival.not_configured') }}</b></div>
            </template><template v-else-if="!page.hasFestival">
                <div class="empty-list"><b>
                    {{ page.waitingText }}
                </b></div>
            </template><template v-else>

                <InsetFrame class="quest-frame quest-frame--narrow">
                    <div class="active-quest">
                        <div class="quest-title">
                            {{ isCollection ? t('festival.phase_collection') : t('festival.phase_rewards') }}
                            <span class="badge-step">{{ isCollection ? '1' : '2' }} / 2</span>
                        </div>
                        <template v-if="!isCollection">
                            <div class="quest-winner">{{ t('festival.winner_banner', { side: t('festival.side_'+page.winnerSide) }) }}</div>
                            <div v-if="page.score?.length" class="quest-score">
                                <div v-for="row in page.score" :key="row.side" :class="{ 'quest-score__win': row.side === page.winnerSide }">
                                    {{ t('festival.score_row', { side: t('festival.score_side_'+row.side), players: money(row.players), points: money(row.points) }) }}
                                </div>
                            </div>
                        </template>
                        <div class="quest-acceptor">
                            {{ isCollection ? t('festival.collection_ends') : t('festival.rewards_ends') }}: <b>{{ page.endDate }}</b>
                        </div>
                        <div class="progress-row">
                            <div class="progress-label">{{ t('festival.time_left') }}: <b>{{ page.leftText }}</b></div>
                            <div class="rep-progress-bar">
                                <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: page.percent+'%' }"></div></div>
                                <div class="rep-progress-bar__border">
                                    <div class="rep-progress-bar__border-left"></div>
                                    <div class="rep-progress-bar__border-right"></div>
                                    <div class="rep-progress-bar__border-center"></div>
                                </div>
                                <div class="rep-progress-bar__text">{{ page.percent }}%</div>
                            </div>
                        </div>
                    </div>
                </InsetFrame>


                <template v-if="page.claimable > 0">
                    <div class="knowledge-section">{{ t('festival.reward_title') }}</div>
                    <form method="post" :action="page.actions.claim" @submit.prevent="act(page.actions.claim)" style="margin-bottom:12px;">

                        <div style="margin-bottom:6px;">{{ t('festival.reward_text', { coins: money(page.claimable) }) }}</div>
                        <span class="butt1 pointer"><span><input type="submit" class="grnn" :disabled="busy || stale" :value="t('festival.claim')"></span></span>
                    </form>
                </template>

                <template v-if="page.phase === 'collection'">
                    <template v-if="! page.participant">
                        <div class="knowledge-section">{{ t('festival.choose_side') }}</div>
                        <div class="festival-sides">
                            <template v-for="side in ['light', 'dark']" :key="side">
                                <form method="post" :action="page.actions.register" @submit.prevent="act(page.actions.register, { side } )">

                                    <input type="hidden" name="side" :value="side">
                                    <span class="butt1 pointer"><span><input type="submit" class="grnn" :disabled="busy || stale" :value="t('festival.join_'+side)"></span></span>
                                </form>
                            </template>
                        </div>
                    </template><template v-else>
                        <div class="knowledge-section">{{ t('festival.stones_title') }}</div>
                        <div class="knowledge-hint">{{ t('festival.stones_hint') }} {{ t('festival.secret_score') }}</div>
                        <StoneRows :page="page" :t="t" :blocked="busy || stale" @act="act" />
                    </template>
                </template><template v-else>
                    <template v-if="! page.participant">
                        <div class="knowledge-hint">{{ t('festival.not_registered') }}</div>
                    </template><template v-else-if="page.isWinner">
                        <InsetFrame class="quest-frame">
                            <div class="active-quest festival-result festival-result--won">
                                <div class="quest-title">{{ t('festival.result_won_title') }}</div>
                                <div>{{ t('festival.result_won_text') }}</div>
                            </div>
                        </InsetFrame>

                        <div class="knowledge-section">{{ t('festival.exchange_title') }}</div>
                        <div class="knowledge-hint">{{ t('festival.exchange_hint') }}</div>
                        <StoneRows :page="page" :t="t" :blocked="busy || stale" exchange @act="act" />

                        <div class="knowledge-section">{{ t('festival.shop_title') }}</div>
                        <div class="knowledge-hint">{{ t('festival.shop_hint') }}</div>
                        <template v-if="page.shopUrl">
                            <div style="margin-bottom:12px;">
                                <span class="butt1 pointer"><span><input type="button" class="grnn" :value="t('festival.shop_open')" @click="openShop"></span></span>
                            </div>
                        </template><template v-else>
                            <div class="empty-list">{{ t('festival.no_shop') }}</div>
                        </template>
                    </template><template v-else>
                        <InsetFrame class="quest-frame">
                            <div class="active-quest festival-result festival-result--lost">
                                <div class="quest-title">{{ t('festival.result_lost_title') }}</div>
                                <div>{{ t('festival.result_lost_text') }}</div>
                            </div>
                        </InsetFrame>
                    </template>
                </template>
            </template>
</template>
            </div>
        </td>
        <td class="tbl-shp-sides rs">&nbsp;</td>
    </tr>
    <tr v-if="page.kind === 'rules'" height="18"><td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td><td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td></tr>
    </tbody>
</table>

</template>
