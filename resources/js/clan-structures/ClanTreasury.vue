<script setup>
import { money,t } from '../shop/display.js';
defineProps({ page:Object,busy:Boolean,message:String,failed:Boolean });
const emit = defineEmits(['act','follow']);
</script>
<template>

<table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
    <tbody>
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="left">

            <table border="0" cellspacing="0" cellpadding="0" width="100%" style="position: relative; top: 0px;">
                <tbody>
                <tr height="21">
<template v-for="tab in [{key:'treasury',url:page.url,label:t('Казна')},{key:'clan',url:page.clanUrl,label:t('Клан')}]" :key="tab.key">
<td width="19"><img :src="`/img/bg/btn/btn-left${tab.key === 'treasury' ? 2 : 1}.gif`" width="19" height="21"><br></td>
<td width="2%" align="center" style="background-position:center top;background-repeat:repeat-x;padding:0 2px 6px" :style="{backgroundImage:`url(/img/bg/btn/btn-cent${tab.key === 'treasury' ? 2 : 1}.gif)`}"><a :href="tab.url" :class="tab.key === 'treasury' ? 'btn_2' : 'btn_1'">{{ tab.label }}</a></td>
<td width="19"><img :src="`/img/bg/btn/btn-right${tab.key === 'treasury' ? 2 : 1}.gif`" width="19" height="21"><br></td>
<td v-if="tab.key === 'treasury'"></td></template>
                </tr>
                </tbody>
            </table>
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" align="left" style="padding: 10px 6px">
<div v-if="message" role="status" style="padding:4px 8px;margin-bottom:8px;background:#fff3cc;border:1px solid #db9f73;color:#461c0b">{{ message }}</div>




            <table class="coll w100 p10h p2v brd2-all" border="0" width="100%">
                <tbody>
                <tr class="bg_l">
                    <td align="left" nowrap="">
                        <b>{{ t('Клан:') }}</b> {{ page.clanName }}
                        &nbsp;
                        <b>{{ t('Казна:') }}</b>
                        <b class="redd">
                            <img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle">
                            {{ money(page.treasury) }}
                        </b>
                    </td>
                    <td align="right" nowrap="">
                        <b>{{ t('Ваши монеты:') }}</b>
                        <b class="redd">
                            <img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle">
                            {{ money(page.money) }}
                        </b>
                        &nbsp;&nbsp;&nbsp;<b class="redd">
                            <img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle">
                            {{ money(page.diamonds) }}
                        </b>
                    </td>
                </tr>
                </tbody>
            </table>

            <br>

            <table class="coll w100 brd2-all" border="0" width="100%">
                <tbody>
                <tr class="bg_l">
                    <td class="brd2 p6h" style="padding: 8px 10px;">
                        <b>{{ t('Ежемесячный налог:') }}</b>
                        <template v-if="page.taxPaid">
                            <span style="color:#397323;">{{ t('оплачен до') }} {{ page.taxPaidUntil }}</span>
                        </template><template v-else>
                            <span class="redd">{{ t('просрочен — чат, навыки, хранилище и клановый рейд заблокированы') }}</span>
                        </template>
                        <br>
                        <span style="color:#777;">
                            {{ t('Стоимость:') }} {{ money(page.taxAmount) }} {{ t('монет из казны за один месяц.') }}
                        </span>
                    </td>
                    <template v-if="page.canPayTax">
                        <td class="brd2 p6h" width="180" align="center" style="padding: 8px 10px;">
                            <form data-clan-action :action="page.url" @submit.prevent="emit('act',$event)" method="post">

                                <input type="hidden" name="action" value="pay_tax">
                                <b class="butt1 pointer"><b><input type="submit" :disabled="busy" :value="t('Оплатить налог')" class="pointer btn_1"></b></b>
                            </form>
                        </td>
                    </template>
                </tr>
                </tbody>
            </table>

            <br>


            <template v-if="page.taxPaid || page.isLeader">
            <table class="coll w100 brd2-all" border="0" width="100%">
                <tbody>
                <tr class="bg_l">
                    <td class="brd2 p6h" style="padding: 8px 10px;" width="50%">
                        <div style="text-align: center;">
                            <b>{{ t('Пополнить казну') }}</b><br><br>
                            <form data-clan-action :action="page.url" @submit.prevent="emit('act',$event)" method="post">

                                <input type="hidden" name="action" value="deposit">
                                <input type="number" name="amount" min="1" value="" class="money-input" :placeholder="t('Сумма')">
                                &nbsp;
                                <b class="butt1 pointer"><b><input type="submit" :disabled="busy" :value="t('Внести')" class="pointer btn_1"></b></b>
                            </form>
                        </div>
                    </td>
                    <template v-if="page.canWithdraw">
                    <td class="brd2 p6h" style="padding: 8px 10px;" width="50%">
                        <div style="text-align: center;">
                            <b>{{ t('Снять из казны') }}</b><br><br>
                            <form data-clan-action :action="page.url" @submit.prevent="emit('act',$event)" method="post">

                                <input type="hidden" name="action" value="withdraw">
                                <input type="number" name="amount" min="1" value="" class="money-input" :placeholder="t('Сумма')">
                                &nbsp;
                                <b class="butt1 pointer"><b><input type="submit" :disabled="busy" :value="t('Снять')" class="pointer btn_1"></b></b>
                            </form>
                        </div>
                    </td>
                    </template><template v-else>
                    <td class="brd2 p6h" style="padding: 8px 10px; color: #999; text-align: center;" width="50%">
                        <b>{{ t('Снять из казны') }}</b><br><br>
                        {{ t('У вас нет прав снимать деньги из казны клана.') }}
                    </td>
                    </template>
                </tr>
                </tbody>
            </table>

            </template>

            <br>


            <table class="coll w100 brd2-all" border="0">
                <colgroup>
                    <col width="130">
                    <col>
                    <col width="110">
                    <col width="110">
                    <col width="90">
                </colgroup>
                <tbody>
                <tr height="17" class="bg_l">
                    <td class="brd2 p6h" align="center"><b>{{ t('Дата') }}</b></td>
                    <td class="brd2 p6h" align="center"><b>{{ t('Игрок') }}</b></td>
                    <td class="brd2 p6h" align="center"><b>{{ t('Сумма') }}</b></td>
                    <td class="brd2 p6h" align="center"><b>{{ t('Баланс казны') }}</b></td>
                    <td class="brd2 p6h" align="center"><b>{{ t('Действие') }}</b></td>
                </tr>
                <template v-for="log in page.logs" :key="log.id">
                    <tr height="17" class="brd2-top">
                        <td class="brd2 p6h" align="center" style="font-size:11px;color:#888;">
                            {{ log.date }}
                        </td>
                        <td class="brd2 p6h" align="center">{{ log.name }}</td>
                        <td class="brd2 p6h" align="center">
                            <img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle">
                            {{ money(log.amount) }}
                        </td>
                        <td class="brd2 p6h" align="center">
                            <img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle">
                            {{ money(log.balance) }}
                        </td>
                        <td class="brd2 p6h" align="center">
                            <template v-if="log.action === 'deposit'">
                                <span class="action-deposit">{{ t('Пополнение') }}</span>
                            </template><template v-else>
                                <span class="action-withdraw">{{ t('Снятие') }}</span>
                            </template>
                        </td>
                    </tr>
                </template><template v-if="!page.logs.length">
                    <tr>
                        <td colspan="5" align="center" style="padding: 10px;">{{ t('Журнал пуст') }}</td>
                    </tr>
                </template>
                </tbody>
            </table>

<table v-if="page.pagination.visible" border="0" cellpadding="0" cellspacing="0" class="pg w100" style="margin-top:6px"><tbody><tr>
<td class="b" width="10"><span style="white-space: nowrap">{{ t('Страницы:') }}&nbsp;</span></td>
<template v-for="(entry,index) in page.pagination.pages" :key="index"><td v-if="entry.ellipsis" class="b" style="padding:0 2px">…</td><td v-else :class="entry.active ? 'pg-act' : 'pg-inact'"><a :href="entry.url" :class="entry.active ? 'pg-act_lnk' : 'pg-inact_lnk'" @click="emit('follow',$event,entry.url)">{{ entry.number }}</a></td></template>
</tr></tbody></table>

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

</template>
