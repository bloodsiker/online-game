<script setup>
import { nextTick,onMounted,onBeforeUnmount,ref,watch } from 'vue';
import { money,itemTooltip } from '../shop/display.js';
import { openWindow } from './display.js';
const props = defineProps({ page:Object,busy:Boolean,message:String,failed:Boolean });
const emit = defineEmits(['act']);
const root = ref(null);
function skillTip(event,skill,visible) { if (skill.magic) window.showSkillEffectInfo?.(event.currentTarget,event,visible ? 2 : 0); }
async function equalize() {
    await nextTick();
    const cards = [...(root.value?.querySelectorAll('.skill-requirements') || [])];
    cards.forEach(card => { card.style.height = ''; });
    const height = Math.max(0,...cards.map(card => card.offsetHeight));
    cards.forEach(card => { card.style.height = height+'px'; });
}
watch(() => props.page,equalize);
onMounted(() => { equalize();window.addEventListener('resize',equalize);window.addEventListener('load',equalize); });
onBeforeUnmount(() => {
    window.removeEventListener('resize',equalize);window.removeEventListener('load',equalize);
    const tip = root.value?.querySelector('[data-tooltip-container="skill_effect_alt"]');
    if (tip) window.showSkillEffectInfo?.(tip,null,0);
});
</script>
<template>
<table border="0" cellspacing="0" cellpadding="0" width="100%">
    <tr height="21">
        <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21" alt=""></td>
        <td align="center" nowrap style="background:url(/img/bg/btn/btn-cent2.gif) center top repeat-x;padding:0 2px 6px;">
            <a :href="page.url" class="btn_2">Скилы</a>
        </td>
        <td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21" alt=""></td>
        <td width="100%"></td>
        <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
        <td align="center" nowrap style="background:url(/img/bg/btn/btn-cent1.gif) center top repeat-x;padding:0 2px 6px;">
            <a :href="page.exitUrl" class="btn_1">Вернуться в локацию</a>
        </td>
        <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
    </tr>
</table>

<table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin-top:10px;">
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="center">
            <table border="0" cellspacing="0" cellpadding="0"><tr height="22">
                <td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td>
                <td align="center" class="tbl-usi_label-center">{{ page.name }}</td>
                <td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td>
            </tr></table>
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" style="padding:8px 10px; text-align:center;">
            <table class="coll brd2-all bg_l p10h" width="100%" style="margin-bottom:10px;"><tr>
                <td align="left"><b>Клан:</b> {{ page.clanName }} &nbsp; <b>Уровень:</b> {{ page.clanLevel }}</td>
                <td align="right"><b>Бонусные очки:</b> <span class="req-ok">{{ money(page.points) }}</span></td>
            </tr></table>




            <div v-if="message" class="message" :class="failed ? 'error' : 'success'" role="status">{{ message }}</div>
<div class="skill-grid" ref="root">
                <template v-for="skill in page.skills" :key="skill.id">

                    <div class="skill-card">
                        <div class="skill-title">{{ skill.name }}<span class="skill-level">Уровень {{ skill.level }} / {{ skill.maxLevel }}</span></div>
                        <div class="skill-icon" :style="skill.magic ? 'cursor:pointer' : ''" :data-tooltip-container="skill.magic ? 'skill_effect_alt' : undefined"
                             data-tooltip-type="Заклинание" :data-tooltip-name="skill.magic?.name" :data-tooltip-image="skill.icon"
                             :data-tooltip-description="skill.magic?.description" :data-tooltip-meta="JSON.stringify(skill.magic?.meta || [])"
                             @mouseenter="skillTip($event,skill,true)" @mouseleave="skillTip($event,skill,false)" @click="skill.magic && openWindow(skill.magic.url,730,550)">
                            <img :src="skill.icon" :alt="skill.iconAlt">
                        </div>
                        <template v-if="skill.magic">
                            <span class="skill-kind" :class="skill.magic.passive ? 'passive' : 'active'">
                                {{ skill.magic.passive ? 'Пассивный навык' : 'Активный навык' }}
                            </span>
                        </template>
                        <div class="skill-desc">{{ skill.description }}</div>
                        <div class="skill-effect">
                            <template v-for="(effect,index) in skill.effects" :key="index">{{ effect }}<br v-if="index < skill.effects.length-1"></template>
                            <template v-if="skill.maxed">Максимальный уровень</template>
                        </div>
                        <template v-if="!skill.maxed && skill.next">
                            <div class="skill-requirements">
                                <div class="req-title">Требования для уровня {{ skill.level+1 }}</div>
                                <div>Уровень: <span :class="skill.hasLevel ? 'req-ok' : 'req-fail'">{{ page.clanLevel }} / {{ skill.next.level }}</span></div>
                                <div>Очки: <span :class="skill.hasPoints ? 'req-ok' : 'req-fail'">{{ money(page.points) }} / {{ money(skill.next.points) }}</span></div>
                                <div>Монеты: <span :class="skill.hasMoney ? 'req-ok' : 'req-fail'">{{ money(page.money) }} / {{ money(skill.next.money) }}</span></div>
                                <template v-if="skill.items.length">
                                    <div class="requirement-items">
                                        <template v-for="item in skill.items" :key="item.id">

                                            <div class="requirement-item" :title="item.name"
                                                 :data-id="item.id"
                                                 @mouseenter="itemTooltip($event,true)"
                                                 @mouseleave="itemTooltip($event,false)">
                                                <img :src="item.image" :alt="item.name">
                                                <span class="requirement-count" :class="item.have >= item.count ? 'req-ok' : 'req-fail'">{{ item.have }} / {{ item.count }}</span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <template v-if="page.canLearn">
                                <form data-clan-action method="post" :action="skill.learnUrl" @submit.prevent="emit('act',$event)" style="margin-top:7px;">

                                    <input type="hidden" name="expected_level" :value="skill.level">
                                    <b class="butt2 pointer" :class="{ disabled: !skill.canLearn }"><b><input type="submit" :value="skill.level ? 'Улучшить' : 'Изучить'" :disabled="busy || !skill.canLearn"></b></b>
                                </form>
                            </template>
                        </template>
                    </div>
                </template><template v-if="!page.skills.length">
                    <div style="padding:25px; font-size:12px; color:#49382d;"><b>Клановые навыки пока не добавлены.</b></div>
                </template>
            </div>
        </td>
        <td class="tbl-shp-sides rs">&nbsp;</td>
    </tr>
    <tr height="18"><td class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb">&nbsp;</td><td class="tbl-shp-sml rb"><b></b></td></tr>
</table>
</template>
