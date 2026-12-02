<script setup>
import { computed, ref } from 'vue';
import { useGamePage } from '../shared/useGamePage.js';
import { t, itemTooltip } from '../shop/display.js';
const props = defineProps({ initialPage: Object });
const { page } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.referred),
    fallback: t('Не удалось обновить список.'),
});
const linkInput = ref(null);
const onlineCount = computed(() => page.value.referred.filter(entry => entry.isOnline).length);
const claimedCount = computed(() => page.value.referred.reduce((sum, entry) => sum + entry.claimedRewardsCount, 0));
const stageGroups = computed(() => {
    const groups = new Map();
    for (const stage of page.value.stages) {
        if (!groups.has(stage.levelThreshold)) groups.set(stage.levelThreshold, []);
        groups.get(stage.levelThreshold).push(stage);
    }
    return [...groups.values()];
});
const byLevel = computed(() => {
    const counts = new Map();
    for (const entry of page.value.referred) {
        const level = entry.level ?? 0;
        counts.set(level, (counts.get(level) ?? 0) + 1);
    }
    return [...counts].sort(([a], [b]) => a - b);
});
async function copyReferralLink() {
    linkInput.value.select();
    if (navigator.clipboard && window.isSecureContext) {
        try { await navigator.clipboard.writeText(page.value.referralLink); return; } catch { /* Retain the selected text and legacy copy fallback. */ }
    }
    document.execCommand('copy');
}
</script>
<template>



<div class="ref-page">


    <table width="100%" border="0" cellspacing="0" cellpadding="0" class="ref-window">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="center">
                <table border="0" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr height="22">
                        <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                        <td align="center" class="tbl-usi-hdr mbg">{{ t('Статистика') }}</td>
                        <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                    </tr>
                    </tbody>
                </table>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg" valign="top" style="padding: 10px 10px 12px;">
                <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                    <tbody>
                    <tr class="bg_l">
                        <td class="b" width="30%" align="right" nowrap>{{ t('Приглашено игроков:') }}</td>
                        <td class="b redd">{{ page.referred.length }}</td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ t('Сейчас в игре:') }}</td>
                        <td class="b redd">{{ onlineCount }}</td>
                    </tr>
                    <tr class="bg_l brd2-top">
                        <td class="b" align="right" nowrap>{{ t('Этапов наград:') }}</td>
                        <td class="b redd">{{ page.stages.length }}</td>
                    </tr>
                    <tr class="brd2-top">
                        <td class="b" align="right" nowrap>{{ t('Наград получено:') }}</td>
                        <td class="b redd">{{ claimedCount }}</td>
                    </tr>
                    <template v-if="page.invitedByName !== null">
                        <tr class="bg_l brd2-top">
                            <td class="b" align="right" nowrap>{{ t('Вас пригласил:') }}</td>
                            <td class="b black">{{ page.invitedByName }}</td>
                        </tr>
                    </template>
                    </tbody>
                </table>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18">
            <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
            <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
            <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
        </tr>
        </tbody>
    </table>


    <table width="100%" border="0" cellspacing="0" cellpadding="0" class="ref-window">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="center">
                <table border="0" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr height="22">
                        <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                        <td align="center" class="tbl-usi-hdr mbg">{{ t('Информация') }}</td>
                        <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                    </tr>
                    </tbody>
                </table>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg" valign="top" style="padding: 10px 10px 12px;">
                <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                    <tbody>
                    <tr class="bg_l">
                        <td class="b" width="30%" align="right" nowrap>{{ t('Ваша реферальная ссылка:') }}</td>
                        <td>
                            <input class="ref-link-input" type="text" readonly :value="page.referralLink" @click="$event.target.select()" id="ref-link" ref="linkInput">
                        </td>
                        <td width="120" align="center">
                            <b class="butt1 pointer"><b><input :value="t('Копировать')" type="button" @click="copyReferralLink" style="width: 100px;" class="redd"></b></b>
                        </td>
                    </tr>
                    </tbody>
                </table>

                <div class="ref-note">
                    <b>{{ t('Реферал') }}</b> {{ t('— игрок, привлечённый вами в игру при помощи вашей реферальной ссылки. Друг должен зарегистрироваться по ней, чтобы попасть в список приглашённых. Когда ваш реферал достигает очередного уровня из таблицы ниже, вы получаете награду — она начисляется автоматически и отображается в разделе «Статистика».') }}
                </div>

                <br>

                <template v-if="!page.stages.length">
                    <div class="ref-empty">{{ t('Этапы наград не настроены.') }}</div>
                </template><template v-else>
                    <div class="step_info_awards">
                    <table class="coll brd2 w100 p6v p6h" cellspacing="0" cellpadding="0" border="0">
                        <tr style="background: #ff000021;">
                            <td width="1%" align="center"><b style="color: #284310 !important;">#</b></td>
                            <td align="center"><b style="color: #284310 !important;">{{ t('Уровень реферала') }}</b></td>
                            <td width="100%" align="center"><b style="color: #284310 !important;">{{ t('Награда') }}</b></td>
                        </tr>

                        <template v-for="(levelStages, i) in stageGroups" :key="levelStages[0].levelThreshold">
                            <tr>
                                <td width="1%" align="center"><b class="redd">{{ i + 1 }}</b></td>
                                <td align="center" nowrap>
                                    <b>{{ levelStages[0].levelThreshold }}</b> {{ t('уровень') }}
                                </td>
                                <td width="100%">
                                    <template v-for="(stage, index) in levelStages" :key="index">
                                        <span style="display: inline-block; vertical-align: middle; margin: 0 6px 2px 0;">
                                        <template v-if="stage.rewardType === 'gold'">
                                            <span :title="t('Золото')"><img src="/img/icon/m_game.gif" border="0" width="11" height="11" align="absmiddle"></span>&nbsp;<b class="redd">{{ stage.rewardValue }}</b>
                                        </template><template v-else-if="stage.rewardType === 'diamond'">
                                            <span :title="t('Бриллианты')"><img src="/img/icon/m_dmd.gif" border="0" width="11" height="11" align="absmiddle"></span>&nbsp;<b class="redd">{{ stage.rewardValue }}</b>
                                        </template><template v-else>
                                            <template v-if="stage.rewardItemId && stage.rewardItemImage">
                                                <table width="59" height="59" cellpadding="0" cellspacing="0" border="0" class="artifact-table"
                                                       :background="stage.rewardItemImage" style="background-repeat: no-repeat; background-position: center; background-size: cover; display: inline-table;">
                                                    <tr>
                                                        <td :data-id="stage.rewardItemId"
                                                            @mouseenter="itemTooltip($event, true)"
                                                            @mouseleave="itemTooltip($event, false)">
                                                            <template v-if="stage.rewardValue > 1">
                                                                <div class="bpdig">{{ stage.rewardValue }}</div>
                                                            </template>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </template><template v-else>
                                                <b class="redd">{{ stage.rewardValue }}x</b> {{ stage.rewardItemName ?? '?' }}
                                            </template>
                                        </template>
                                        </span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </table>
                    </div>
                </template>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18">
            <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
            <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
            <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
        </tr>
        </tbody>
    </table>


    <table width="100%" border="0" cellspacing="0" cellpadding="0" class="ref-window">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="center">
                <table border="0" cellspacing="0" cellpadding="0">
                    <tbody>
                    <tr height="22">
                        <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                        <td align="center" class="tbl-usi-hdr mbg">{{ t('Количество рефералов') }}</td>
                        <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                    </tr>
                    </tbody>
                </table>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg" valign="top" style="padding: 10px 10px 12px;">
                <template v-if="!page.referred.length">
                    <div class="ref-empty">{{ t('Вы ещё никого не пригласили.') }}</div>
                </template><template v-else>
                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tbody>
                        <tr valign="top">
                            <td width="170">
                                <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                                    <tbody>
                                    <tr>
                                        <td class="b" width="30%">{{ t('Уровень') }}</td>
                                        <td class="b">{{ t('Количество') }}</td>
                                    </tr>
                                    <template v-for="([lvl, count], index) in byLevel" :key="lvl">
                                        <tr :class="index % 2 === 0 ? 'bg_l' : ''">
                                            <td class="brd2-top brd2-bt b">{{ lvl > 0 ? lvl : '-' }}</td>
                                            <td class="brd2-top brd2-bt">{{ count }}</td>
                                        </tr>
                                    </template>
                                    </tbody>
                                </table>
                            </td>
                            <td width="10"></td>
                            <td>
                                <table class="coll w100 p10h p4v brd2-all" cellspacing="0" cellpadding="0" border="0">
                                    <tbody>
                                    <tr>
                                        <td class="b">{{ t('Игрок') }}</td>
                                        <td class="b" width="58" align="center">{{ t('Уровень') }}</td>
                                        <td class="b" width="68" align="center">{{ t('Статус') }}</td>
                                        <td class="b" width="104" align="center">{{ t('Был онлайн') }}</td>
                                        <td class="b" width="86" align="center">{{ t('Награды') }}</td>
                                    </tr>
                                    <template v-for="(referral, index) in page.referred" :key="referral.userId">
                                        <tr :class="index % 2 === 0 ? 'bg_l' : ''">
                                            <td class="brd2-top brd2-bt">
                                                <template v-if="referral.userId > 0">
                                                    <a :href="referral.infoUrl" target="_blank"
                                                       :class="referral.isOnline ? '' : 'user_offline'">
                                                        <b>{{ referral.name }}</b>
                                                    </a>
                                                </template><template v-else>
                                                    <b class="user_offline">{{ referral.name }}</b>
                                                </template>
                                            </td>
                                            <td class="brd2-top brd2-bt b" align="center">{{ referral.level ?? '-' }}</td>
                                            <td class="brd2-top brd2-bt" align="center">
                                                <template v-if="referral.isOnline">
                                                    <span class="online-dot"></span>{{ t('Да') }}
                                                </template><template v-else>
                                                    <span class="offline-dot"></span>{{ t('Нет') }}
                                                </template>
                                            </td>
                                            <td class="brd2-top brd2-bt user_offline" align="center">{{ referral.lastOnlineLabel ?? '-' }}</td>
                                            <td class="brd2-top brd2-bt" align="center"><b class="redd">{{ referral.claimedRewardsCount }}</b> / {{ referral.totalStagesCount }}</td>
                                        </tr>
                                    </template>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </template>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18">
            <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
            <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
            <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
        </tr>
        </tbody>
    </table>

</div>

</template>
