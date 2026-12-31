<script setup>
import { computed,onMounted,onBeforeUnmount,ref,watch } from 'vue';
import { everySecond } from '../shared/timers.js';
import { money,t } from '../shop/display.js';
import BossPlayer from './BossPlayer.vue';
import BossReceipts from './BossReceipts.vue';
import { openWindow } from './display.js';
const props = defineProps({ page:Object,busy:Boolean,message:String,failed:Boolean });
const emit = defineEmits(['act']);
let offset = props.page.serverTime-Math.floor(Date.now()/1000);
const now = ref(props.page.serverTime);
watch(() => props.page, value => { offset = value.serverTime-Math.floor(Date.now()/1000); now.value = value.serverTime; });
let clock;
onMounted(() => { clock = everySecond(() => { now.value = Math.floor(Date.now()/1000)+offset; }); });
onBeforeUnmount(() => clock?.());
const pct = computed(() => props.page.boss ? Math.round(props.page.boss.hp/props.page.boss.maxHp*100) : 0);
function compact(seconds) {
    if (seconds < 60) return seconds+'с';
    const minutes = Math.ceil(seconds/60);
    return [Math.floor(minutes/1440),Math.floor(minutes/60)%24,minutes%60].map((value,index) => value ? value+['д','ч','м'][index] : '').filter(Boolean).join(' ');
}
const plural = new Intl.PluralRules('ru');
function duration(seconds) {
    let remaining = seconds;
    const parts = [];
    for (const [unit,forms] of [[86400,{one:'день',few:'дня',many:'дней',other:'дней'}],[3600,{one:'час',few:'часа',many:'часов',other:'часов'}],[60,{one:'минута',few:'минуты',many:'минут',other:'минут'}]]) {
        const value = Math.floor(remaining/unit);remaining %= unit;
        if (value) parts.push(value+' '+forms[plural.select(value)]);
    }
    if (!parts.length && remaining > 0) parts.push(remaining+' сек.');
    return parts.join(' ') || '0 минут';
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
                    <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21"><br></td>
                    <td align="center" style="background: url(/img/bg/btn/btn-cent2.gif) center top repeat-x; padding: 0px 8px 6px; white-space: nowrap;">
                        <a :href="page.url" class="btn_2" style="white-space: nowrap;">{{ page.name }}</a>
                    </td>
                    <td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21"><br></td>
                    <td width="100%"></td>
                    <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21"><br></td>
                    <td align="center" style="background: url(/img/bg/btn/btn-cent1.gif) center top repeat-x; padding: 0px 8px 6px; white-space: nowrap;">
                        <a :href="page.exitUrl" class="btn_1" style="white-space: nowrap;">Выход</a>
                    </td>
                    <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21"><br></td>
                </tr>
                </tbody>
            </table>
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" align="left" style="padding: 10px 6px">

            <div class="clan-boss-layout">
            <div class="clan-boss-main">
<div v-if="message" class="message-bar" :class="failed ? 'error' : 'success'" role="status">{{ message }}</div>




            <template v-if="page.dungeon === null">
                <div class="empty-state">Логово ещё не привязано к данжу. Попросите администрацию настроить структуру.</div>
            </template><template v-else-if="!page.hasClan">
                <div class="empty-state">Вы не состоите в клане. Клан-босс доступен только кланам.</div>
            </template><template v-else>
                <template v-if="page.run === null">
                    <div class="info-bar">
                        <span class="info-pill"><span class="lbl">Окно похода:</span>&nbsp;<b class="redd">{{ page.dungeon.duration }}</b></span>
                        <span class="info-pill"><span class="lbl">Требуемый уровень:</span>&nbsp;<b class="redd">{{ page.dungeon.minLevel }}</b></span>
                        <template v-if="page.dungeon.needsKey">
                            <span class="info-pill">Для открытия нужен ключ</span>
                        </template>
                    </div>

                    <div class="empty-state">
                        <b>Поход не открыт.</b> Боссы идут по очереди: от слабого к сильному.
                    </div>

                    <div class="action-row">
                        <template v-if="page.canOpen">
                            <form data-clan-action method="post" class="clan-boss-csrf-refresh-form" @submit.prevent="emit('act',$event)" :action="page.openUrl">

                                <span class="butt1 pointer"><span><input value="Открыть поход" type="submit" :disabled="busy" class="redd" style="width:140px;"></span></span>
                            </form>
                        </template><template v-else>
                            <div class="empty-state" style="margin-bottom:0;">
                                <template v-if="!page.canLeadOpen">
                                    У вас нет прав начинать бой с клан-боссом.
                                </template><template v-else-if="!page.onLocation">
                                    Подойдите к логову, чтобы открыть поход.
                                </template><template v-else-if="!page.meetsLevel">
                                    Для открытия похода нужен уровень {{ page.dungeon.minLevel }}.
                                </template>
                            </div>
                        </template>
                    </div>
                </template><template v-else>
                    <div class="info-bar">
                        <span class="info-pill"><span class="lbl">Клан:</span>&nbsp;<b class="redd">{{ page.clanName }}</b></span>
                        <span class="info-pill"><span class="lbl">Этап:</span>&nbsp;<b class="redd">{{ page.run.stageNumber }}</b>&nbsp;из&nbsp;<b class="redd">{{ page.stages.length }}</b></span>
                        <span class="info-pill"><span class="lbl">До конца похода:</span>&nbsp;<b class="redd">{{ page.run.expiresAt !== null ? duration(Math.max(0,page.run.expiresAt-now)) : 'без ограничения' }}</b></span>
                        <span class="info-pill"><span class="lbl">Пакет:</span>&nbsp;<b class="redd">{{ page.dungeon.batchSize }}</b>&nbsp;ударов, восстановление через <b class="redd">{{ page.dungeon.cooldownHours }} ч.</b></span>
                    </div>

                    <template v-if="page.boss !== null">

                        <div class="boss-card">
                            <div class="boss-name">
                                <span>⚔ {{ page.boss.name }}</span>
                                <span class="boss-hp-numbers">{{ money(page.boss.hp) }} / {{ money(page.boss.maxHp) }} HP ({{ pct }}%)</span>
                            </div>
                            <div class="hpbar"><div :style="{width:pct+'%'}"></div></div>
                            <div class="boss-sub-info">
                                <span><span class="lbl">Фаза:</span>&nbsp;<b>{{ page.boss.phase }}</b></span>
                                <template v-if="page.hitsLeft !== null">
                                    <span><span class="lbl">Ударов в пакете осталось:</span>&nbsp;<b class="redd">{{ page.hitsLeft }}/{{ page.dungeon.batchSize }}</b></span>
                                    <span>
                                        <span class="lbl">Следующий пакет:</span>&nbsp;
                                        <template v-if="page.availableAt !== null">
                                            <b class="redd" :data-countdown-cooldown-until="page.availableAt" data-countdown-fallback="доступен">{{ page.availableAt > now ? 'через '+compact(page.availableAt-now) : 'доступен' }}</b>
                                        </template><template v-else>
                                            <b class="grnn">доступен</b>
                                        </template>
                                    </span>
                                </template>
                                <template v-if="page.hasContribution">
                                    <span><span class="lbl">{{ t('Ваш урон по текущему боссу:') }}</span>&nbsp;<b class="redd">{{ money(page.myDamage) }}</b>&nbsp;({{ t('Ударов') }}: <b>{{ page.myHits }}</b>)</span>
                                    <span><span class="lbl">{{ t('Ваш урон за весь поход:') }}</span>&nbsp;<b class="redd">{{ money(page.myRunDamage) }}</b>&nbsp;({{ t('Ударов') }}: <b>{{ page.myRunHits }}</b>)</span>
                                </template>
                            </div>
                        </div>

                        <div class="action-row">
                            <template v-if="page.onLocation && page.boss.active && page.canAttack">
                                <form data-clan-action method="post" class="clan-boss-csrf-refresh-form" @submit.prevent="emit('act',$event)" :action="page.attackUrl">

                                    <span class="butt1 pointer"><span><input value="Атаковать босса" type="submit" :disabled="busy" class="redd" style="width:140px;"></span></span>
                                </form>
                            </template><template v-else-if="!page.onLocation">
                                <div class="empty-state" style="margin-bottom:0;">Подойдите к логову, чтобы атаковать.</div>
                            </template>
                        </div>
                    </template><template v-else>
                        <div class="empty-state"><b>Босс сейчас недоступен.</b></div>
                    </template>

                    <span class="section-title">{{ t('Рейтинг урона за весь поход') }}</span>
                    <template v-if="page.rating.length > 0">
                        <table class="history-tbl" cellspacing="0" cellpadding="0">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th title="Ник члена клана">Ник игрока</th>
                                <th :title="t('Суммарный урон по всем боссам этого похода')">{{ t('Урон за поход') }}</th>
                                <th :title="t('Суммарное число ударов по всем боссам этого похода')">{{ t('Ударов') }}</th>
                                <th :title="t('Получена награда хотя бы за один этап')">{{ t('Награда за этапы') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            <template v-for="(row,i) in page.rating" :key="row.player?.id ?? i">

                                <tr :class="row.player?.me ? 'me-row' : (i % 2 ? 'bg_l' : '')">
                                    <td class="rank-cell" :class="`rank-${i+1}`">{{ i + 1 }}</td>
                                    <td class="player-cell">
                                        <template v-if="row.player !== null">
                                            <BossPlayer :player="row.player" />
                                        </template><template v-else>
                                            —
                                        </template>
                                    </td>
                                    <td align="center"><b class="redd">{{ money(row.damage) }}</b></td>
                                    <td align="center"><b>{{ row.hits }}</b></td>
                                    <td align="center">
                                        <span class="reward-badge" :class="row.rewarded ? 'given' : 'pending'">{{ row.rewarded ? 'выдана' : '—' }}</span>
                                    </td>
                                </tr>
                            </template>
                            </tbody>
                        </table>
                    </template><template v-else>
                        <div class="empty-state">{{ t('В этом походе пока нет участников, наносивших удары.') }}</div>
                    </template>
                </template>
            </template>

            <template v-if="page.stages.length > 0">
                <span class="section-title">Боссы похода</span>
                <table class="history-tbl" cellspacing="0" cellpadding="0">
                    <thead>
                    <tr>
                        <th>№</th>
                        <th>Этап</th>
                        <th>Ур.</th>
                        <th>{{ t('Состояние') }}</th>
                        <th :title="t('От появления босса до его убийства, включая паузы')">{{ t('Время на убийство') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    <template v-for="(stage,index) in page.stages" :key="stage.id">

                        <tr :class="index % 2 === 0 ? 'bg_l' : ''">
                            <td align="center">{{ stage.number }}</td>
                            <td>
                                <template v-if="stage.url">
                                    <a :href="stage.url" @click.prevent="openWindow(stage.url,730,850)">{{ stage.name }}</a>
                                </template><template v-else>
                                    {{ stage.name }}
                                </template>
                            </td>
                            <td align="center">{{ stage.level }}</td>
                            <td align="center" :data-stage-status="stage.id">
                                <b v-if="stage.status === 'killed'" class="grnn">{{ t('Повержен') }}</b>
<b v-else-if="stage.status === 'active'" class="redd">{{ t('Текущий') }}</b>
<span v-else-if="['skipped','expired'].includes(stage.status)" class="redd">{{ t('Время вышло') }}</span>
<span v-else-if="page.run" class="lbl">{{ t('Не открыт') }}</span><span v-else class="lbl" :title="t('Нет активного похода')">—</span>
                            </td>
                            <td align="center" :data-stage-duration="stage.id">
                                {{ stage.duration }}
                            </td>
                        </tr>
                    </template>
                    </tbody>
                </table>
            </template>

            <template v-if="page.run !== null">
                <BossReceipts :groups="page.receipts" />
            </template>
            </div>

            <template v-if="page.image">
                <div class="clan-boss-art">
                    <img :src="page.image" :alt="page.name">
                </div>
            </template>
            </div>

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
