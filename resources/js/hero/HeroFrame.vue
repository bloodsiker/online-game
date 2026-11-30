<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import HeroEffect from './HeroEffect.vue';
import HeroPremium from './HeroPremium.vue';
import { useHeroEffects } from './useHeroEffects.js';

const props = defineProps({ hero: { type: Object, required: true } });
const t = (key) => window.gameTranslate(key);

const level = ref(props.hero.level);
const levelGhost = ref(null); // старый уровень, который «улетает» при повышении
const levelHidden = ref(false);
const levelAppearing = ref(false);
const hp = reactive({ ...props.hero.hp });
const mp = reactive({ ...props.hero.mp });
const experience = ref(props.hero.experience);
const money = ref(props.hero.money);
const diamond = ref(props.hero.diamond);
const effects = useHeroEffects();
const timers = new Set();

// Как format_money() на бекенде: пробел между разрядами, без дробной части.
const formatMoney = (value) => Math.trunc(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

function later(callback, ms) {
    const timer = setTimeout(() => {
        timers.delete(timer);
        callback();
    }, ms);
    timers.add(timer);
}

function levelUp(newLevel) {
    levelGhost.value = level.value;
    levelHidden.value = true;
    experience.value = '0.0';
    later(() => {
        level.value = newLevel;
        levelHidden.value = false;
        levelAppearing.value = true;
        later(() => {
            levelGhost.value = null;
            levelAppearing.value = false;
        }, 800);
    }, 600);
}

function setBar(target, value) {
    target.current = value.current;
    target.max = value.max;
    target.percent = (value.current / value.max) * 100;
}

// Состояние героя присылают оболочка и игровые страницы через sendToFrame('character-frame', …).
function onMessage(event) {
    if (event.origin !== window.location.origin || !event.data || typeof event.data !== 'object') return;
    const data = event.data;
    if (data.hp !== undefined) setBar(hp, data.hp);
    if (data.mp !== undefined) setBar(mp, data.mp);
    if (data.money !== undefined) money.value = data.money;
    if (data.diamond !== undefined) diamond.value = data.diamond;
    if (data.lvl !== undefined && data.lvl > level.value) {
        levelUp(data.lvl);
        return;
    }
    if (data.experience !== undefined) experience.value = data.experience;
    if (data.blessing !== undefined) effects.upsert({ ...data.blessing, is_curse: false });
    if (data.curse !== undefined) effects.upsert({ ...data.curse, is_curse: true });
    if (Array.isArray(data.appliedEffects)) data.appliedEffects.forEach((effect) => effects.upsert(effect));
    // Снимаем иконку сразу по ответу использования предмета, не дожидаясь heartbeat.
    if (Array.isArray(data.removedEffects)) data.removedEffects.forEach((id) => id && effects.remove(id));
    if (Array.isArray(data.effects)) effects.synchronize(data.effects);
}

function openCharacter() {
    if (typeof window.parent?.sendDataToGame === 'function') {
        window.parent.sendDataToGame(props.hero.urls.character);
        return;
    }
    window.location.href = props.hero.urls.character;
}

function openAdminTools() {
    window.parent.openAdminToolsModal?.();
}

props.hero.effects.forEach((effect) => effects.upsert(effect));

onMounted(() => window.addEventListener('message', onMessage));
onBeforeUnmount(() => {
    window.removeEventListener('message', onMessage);
    timers.forEach(clearTimeout);
});
</script>

<template>
    <div v-if="hero.isAdmin" class="influence-card__title">
        <a href="#" @click.prevent="openAdminTools">{{ t('Админ') }}</a>
    </div>

    <HeroPremium v-if="hero.premium" :premium="hero.premium" />

    <table width="220" border="0" cellspacing="0" cellpadding="0">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="center"></td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg" valign="top" style="padding: 4px 0 4px 0">
                <div class="player-card">
                    <div class="card-header">
                        <div class="level-info" :style="levelGhost !== null ? { position: 'relative' } : null">
                            <div id="playerLevel" class="level-number" :class="{ 'new-level-appear': levelAppearing }"
                                 :style="levelHidden ? { opacity: 0 } : null">{{ level }}</div>
                            <div v-if="levelGhost !== null" class="level-number level-up-animation"
                                 style="position: absolute; top: 50%; transform: translateX(-50%);">{{ levelGhost }}</div>
                        </div>

                        <div class="stats-bars">
                            <div class="stat-bar">
                                <div id="hpBar" class="stat-fill hp-fill" :style="{ width: `${hp.percent}%` }"></div>
                                <div id="hpText" class="stat-text">{{ hp.current }} / {{ hp.max }}</div>
                            </div>
                            <div class="stat-bar">
                                <div id="manaBar" class="stat-fill mana-fill" :style="{ width: `${mp.percent}%` }"></div>
                                <div id="manaText" class="stat-text">{{ mp.current }} / {{ mp.max }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="card-money">
                        <b class="redd">
                            <span :title="t('Монеты')"><img src="/img/icon/m_game.gif" :alt="t('Монеты')" width="11" height="11" align="absmiddle"></span>
                            <span id="playerMoney">{{ formatMoney(money) }}</span>
                        </b>
                        <b class="redd">
                            <span :title="t('Бриллиант')"><img src="/img/icon/m_dmd.gif" :alt="t('Бриллиант')" width="11" height="11" align="absmiddle"></span>
                            <span id="playerDiamond">{{ formatMoney(diamond) }}</span>
                        </b>
                    </div>

                    <div class="avatar-container">
                        <div class="avatar-frame" @click="openCharacter">
                            <img id="avatarImg" :src="hero.avatar" :alt="t('Аватар гравця')" class="avatar-img">
                        </div>
                    </div>

                    <div class="experience-section">
                        <div class="exp-body">
                            <div class="exp-bar"><div id="expBar" class="exp-fill" :style="{ width: `${experience}%` }"></div></div>
                            <span id="expPercentage" class="exp-percentage">{{ experience }}%</span>
                        </div>
                    </div>

                    <!-- Полосу задержки после действия ведёт оболочка (startCooldown в index.blade.php) прямо через DOM. -->
                    <div class="cooldown-section">
                        <div class="cooldown-bar"><div id="cooldownBar" class="cooldown-fill" style="width: 100%"></div></div>
                    </div>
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

    <br>

    <div v-show="effects.blessings.value.length || effects.curses.value.length" id="effectsContainer" style="margin-top: 4px;">
        <div class="effects-container">
            <div v-show="effects.blessings.value.length" id="blessingsSection" class="effects-section">
                <div id="blessingsList" class="effects-list">
                    <HeroEffect v-for="effect in effects.blessings.value" :key="effect.id" :effect="effect"
                                :percent="effects.percentLeft(effect)" :seconds="effects.secondsLeft(effect)" />
                </div>
            </div>
            <div v-show="effects.curses.value.length" id="cursesSection" class="effects-section curses" style="margin-top: 3px;">
                <div id="cursesList" class="effects-list">
                    <HeroEffect v-for="effect in effects.curses.value" :key="effect.id" :effect="effect"
                                :percent="effects.percentLeft(effect)" :seconds="effects.secondsLeft(effect)" />
                </div>
            </div>
        </div>
    </div>
</template>
