<script setup>
import { useGamePage } from '../shared/useGamePage.js';
import { itemTooltip, t } from '../shop/display.js';
const props = defineProps({ initialPage: Object });
const { page, busy, stale, message, failed, mutate } = useGamePage(props.initialPage, {
    valid: value => Array.isArray(value?.books),
    fallback: t('Не удалось обновить список гримуаров.'),
    result(data) {
        data.success = data.ok;
        if (data.ok) window.top.refreshHotbar?.();
    },
    applied(data) { window.itemTooltip = data.tooltips; },
});
function openInfo(event, height) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', `width=730,height=${height},resizable=yes,scrollbars=yes`);
}
async function learn(book) {
    if (busy.value || stale.value || !book.canLearn) return;
    await mutate(book.learnUrl, new URLSearchParams());
}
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
                    <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21"></td>
                    <td width="130" align="center" style="background: url(/img/bg/btn/btn-cent2.gif) center top repeat-x; padding: 0px 2px 4px;">
                        <a :href="page.url" class="btn_2">{{ t('Наставник магии') }}</a>
                    </td>
                    <td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21"></td>

                    <td></td>

                    <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21"></td>
                    <td width="2%" align="center" style="background: url(/img/bg/btn/btn-cent1.gif) center top repeat-x; padding: 0px 2px 4px;">
                        <a :href="page.exitUrl" class="btn_1">{{ t('Выход') }}</a>
                    </td>
                    <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21"></td>
                </tr>
                </tbody>
            </table>
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" style="padding:8px 10px; text-align:center;">
            <table class="coll brd2-all bg_l p10h p2v craft-summary" width="100%">
                <tbody><tr>
                    <td align="left"><b>{{ page.name }}</b></td>
                    <td align="right" style="color:#955c4a;">
                        <b>{{ t('Колдовство:') }}</b>
                        <b class="redd">{{ page.magicLevel }}</b>
                        &nbsp;&nbsp;<b>{{ t('Интеллект:') }}</b>
                        <b class="redd">{{ page.intelligence }}</b>
                        &nbsp;&nbsp;<b>{{ t('Мудрость:') }}</b>
                        <b class="redd">{{ page.wisdom }}</b>
                    </td>
                </tr></tbody>
            </table>

            <div id="trainer-message" role="status"><div v-if="message" class="message" :class="{ ok: !failed }">{{ message }}</div></div>

            <table class="craft-container" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                <tr>
                    <td width="10" height="10" class="common-inner-block-tl"></td>
                    <td height="10" class="common-inner-block-t"></td>
                    <td width="10" height="10" class="common-inner-block-tr"></td>
                </tr>
                <tr>
                    <td class="common-inner-block-l"><img src="/main/images/blank.gif" width="10" alt=""></td>
                    <td class="common-inner-block-bg">
                        <div class="craft-hint">{{ t('Прочитайте гримуар, чтобы навсегда выучить его заклинание. Книга расходуется, более высокий ранг заменяет предыдущий.') }}</div>

                        <template v-for="book in page.books" :key="book.id">

                            <table class="grimoire" width="100%" border="0" cellspacing="0" cellpadding="0">
                                <tbody>
                                <tr>
                                    <td width="8" height="10" class="gp-frame-tl"></td>
                                    <td height="10" class="gp-frame-t"></td>
                                    <td width="8" height="10" class="gp-frame-tr"></td>
                                </tr>
                                <tr>
                                    <td width="8" class="gp-frame-l"><img src="/img/bg/blank.gif" width="8" alt=""></td>
                                    <td class="gp-frame-bg" align="center">
                                        <div class="grimoire__title" :style="{ color: book.color }" :data-id="book.id"
                                             @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ book.name }}</div>
                                        <div class="grimoire__row">
                                            <div class="grimoire__operand">
                                                <a class="upgrade-icon" :href="book.infoUrl"
                                                   :data-id="book.id" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"
                                                   @click="openInfo($event, 700)">
                                                    <img :src="book.image" :alt="book.name">
                                                </a>
                                                <span class="grimoire__count">×{{ book.count }}</span>
                                            </div>

                                            <span class="grimoire__symbol" aria-hidden="true">→</span>

                                            <div class="grimoire__operand">
                                                <a class="upgrade-icon grimoire__skill-icon" :href="book.skill.infoUrl"
                                                   :title="book.skill.name"
                                                   :data-id="`magic_skill_${book.skill.id}`" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"
                                                   @click="openInfo($event, 550)">
                                                    <template v-if="book.skill.image">
                                                        <img :src="book.skill.image" :alt="book.skill.name">
                                                    </template><template v-else>
                                                        <span class="grimoire__skill-glyph" :class="book.skill.badgeClass" aria-hidden="true">✦</span>
                                                    </template>
                                                </a>
                                                <span class="grimoire__count"><span class="skill-type-badge" :class="book.skill.badgeClass">{{ book.skill.badgeLabel }}</span></span>
                                            </div>

                                            <div class="grimoire__skill">
                                                <div class="grimoire__skill-name">
                                                    <a :href="book.skill.infoUrl"
                                                       :data-id="`magic_skill_${book.skill.id}`" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)"
                                                       @click="openInfo($event, 550)">{{ book.skill.name }}</a>
                                                </div>
                                                <template v-if="book.skill.mana > 0">
                                                    <div class="grimoire__badges">
                                                        <span class="skill-type-badge badge-mana">{{ book.skill.mana }} MP</span>
                                                    </div>
                                                </template>
                                                <div class="grimoire__lines">
                                                    <template v-if="book.skill.maxDamage > 0">
                                                        <div>{{ t('Урон:') }} <b>{{ book.skill.minDamage }} – {{ book.skill.maxDamage }}</b></div>
                                                    </template>
                                                    <template v-if="book.skill.healing > 0">
                                                        <div>{{ t('Лечение:') }} <b>{{ book.skill.healing }}</b></div>
                                                    </template>
                                                    <template v-if="book.skill.cooldown > 0">
                                                        <div>{{ t('Перезарядка:') }} <b>{{ book.skill.cooldown }} {{ t('сек.') }}</b></div>
                                                    </template>
                                                    <template v-for="effect in book.skill.effects" :key="effect.id">
                                                        <div>{{ t('Эффект:') }} <b>{{ effect.name }}</b>
                                                            <span>({{ effect.chance }}%, {{ effect.duration }} {{ t('сек.') }})</span>
                                                            <div v-html="effect.bonusesHtml"></div>
                                                        </div>
                                                    </template>
                                                    <div v-for="(bonus, index) in book.skill.bonuses" :key="index">{{ bonus.label }}: <b>{{ bonus.value }}</b></div>
                                                    <template v-if="book.skill.description">
                                                        <div class="grimoire__desc">{{ book.skill.description }}</div>
                                                    </template>
                                                </div>
                                            </div>

                                            <div class="grimoire__reqs">
                                                <div class="grimoire__reqs-title">{{ t('Требования') }}</div>
                                                <template v-for="(req, index) in book.requirements" :key="index">
                                                    <div class="grimoire__req">
                                                        <span>{{ req.label }}</span>
                                                        <span :class="req.met ? 'req-ok' : 'req-fail'">{{ req.current }} / {{ req.required }}</span>
                                                    </div>
                                                </template>
                                                    <div v-if="!book.requirements.length" class="req-ok" style="text-align:center;">{{ t('Нет требований') }}</div>

                                            </div>

                                            <form class="grimoire__action" method="post" :action="book.learnUrl" style="margin:0" @submit.prevent="learn(book)">
                                                <template v-if="book.alreadyLearned">
                                                    <span class="grimoire__learned">{{ t('Уже изучено') }}</span>
                                                </template><template v-else>
                                                    <span class="butt1 pointer" :class="{ disabled: !book.canLearn }"><span>
                                                        <input type="submit" class="grnn learn-book" :value="t('Выучить')"
                                                               :disabled="busy || stale || !book.canLearn">
                                                    </span></span>
                                                </template>
                                            </form>
                                        </div>
                                    </td>
                                    <td width="8" class="gp-frame-r"><img src="/img/bg/blank.gif" width="8" alt=""></td>
                                </tr>
                                <tr>
                                    <td width="8" height="10" class="gp-frame-bl"></td>
                                    <td height="10" class="gp-frame-b"></td>
                                    <td width="8" height="10" class="gp-frame-br"></td>
                                </tr>
                                </tbody>
                            </table>
                        </template>
                            <div v-if="!page.books.length" class="empty-list"><b>{{ t('В рюкзаке нет гримуаров. Купите их в Башне магов или найдите в сундуках.') }}</b></div>

                    </td>
                    <td class="common-inner-block-r"><img src="/main/images/blank.gif" width="10" alt=""></td>
                </tr>
                <tr>
                    <td width="10" height="10" class="common-inner-block-bl"></td>
                    <td height="10" class="common-inner-block-b"></td>
                    <td width="10" height="10" class="common-inner-block-br"></td>
                </tr>
                </tbody>
            </table>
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
</template>
