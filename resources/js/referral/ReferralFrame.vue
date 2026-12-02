<script setup>
import { useGamePage } from '../shared/useGamePage.js';
import { t } from '../shop/display.js';
const props = defineProps({ initialPage: Object });
const { page } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.referred),
    fallback: t('Не удалось обновить список.'),
});
function openReferralPage() {
    window.top.toggleMap?.(false);
    if (window.top.toLocation) window.top.toLocation(page.value.referralUrl, true);
    else window.location.href = page.value.referralUrl;
}
</script>
<template>
<table cellpadding="0" cellspacing="0" width="100%" height="100%" border="0">
    <tbody>
    <tr class="lgb" width="100%" height="100%" style="vertical-align: top">
        <td width="1%" class="lgb-left" style="background-position-y: -5px;"><img src="/img/icon/d.gif" width="15" height="1"><br></td>
        <td valign="top" style="padding: 4px 4px 22px;">
            <template v-for="referral in page.referred" :key="referral.userId">
                <div class="info">
                    <a :href="referral.infoUrl" target="_blank"
                       class="pnick" :title="t('Информация о персонаже')"><b>{{ referral.name }}</b></a>
                    <span class="lvl">[{{ referral.level }} {{ t('ур.') }}]</span>
                    <template v-if="referral.claimedRewardsCount > 0">
                        <span class="claims">&mdash; {{ t('наград:') }} {{ referral.claimedRewardsCount }}</span>
                    </template>
                </div>
            </template><template v-if="!page.referred.length">
                <br><br>
                <div align="center"><b class="redd">{{ t('У Вас нет рефералов.') }}</b></div>
            </template>

            <br>
            <div align="center">
                <a href="#" class="cht-btn-parent cht-btn-left" @click.prevent="openReferralPage"><span class="cht-btn-right"><span class="cht-btn">{{ t('Информация') }}</span></span></a>
            </div>
        </td>
        <td width="1%" class="lgb-right" style="background-position-y: -5px;"><img src="/img/icon/d.gif" width="15" height="1"><br></td>
    </tr>
    <tr style="position: absolute; bottom: 0; left: -3px">
        <td class="tbl-main_separator-v" width="3">
            <img src="/img/bg/separator_v.gif" width="3" height="1">
        </td>
        <td width="100%" height="18" style="background: url(/img/bg/tbl-main_users-bottom.gif) repeat-x; padding-left: 14px; color: rgb(66, 42, 23);">
            <b>{{ t('Рефералов:') }}</b> <b style="color:#FF0000;">{{ page.referred.length }}</b>
        </td>
    </tr>
    </tbody>
</table>
</template>
