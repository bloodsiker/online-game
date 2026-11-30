<script setup>
import { onMounted, onUnmounted, ref, shallowRef } from 'vue';
import BattleActions from './BattleActions.vue';
import BattleParticipants from './BattleParticipants.vue';
import { openFightInfo, translate as t } from './battle-ui';

const props = defineProps({ initialBattle: { type: Object, required: true } });
const battle = shallowRef(props.initialBattle);
const player = shallowRef(battle.value.player);
const message = ref(battle.value.message ?? '');
const pending = ref(false);
let leaving = false;
let announcedBattle = null;

function applyBattle(next) {
    battle.value = next;
    message.value = next.message ?? '';
    window.availableMoves = [];
    window.battleTarget = next.active && next.target ? {
        battleId: next.id,
        monsterId: next.target.id,
        attackUrlTemplate: next.urls.attack,
    } : null;
    document.body.dataset.soundBattle = next.active ? String(next.id) : '';

    if (next.player) {
        player.value = next.player;
        window.parent.sendToFrame?.('character-frame', next.player);
    }
    if (next.currentLocationId != null) {
        window.parent.sendToFrame?.('map-frame', { currentLocationId: next.currentLocationId });
    }
    if (next.active && next.target && next.id !== announcedBattle) {
        const chatFrame = window.parent.document.getElementById('chat-frame');
        chatFrame?.contentWindow?.frames['chat_log']?.addBattleEntry?.({
            battleId: next.id,
            battleUrl: next.urls.log,
            monsterName: next.target.name,
        });
        announcedBattle = next.id;
    }
}

async function readResponse(url, method) {
    const response = await window.GameActionRequest.request(url, {
        method,
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        refreshWhenIdle: method === 'POST',
    });
    const data = await response.json().catch(() => null);
    if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
    if (!response.ok || (!data?.battle && !data?.redirect)) {
        throw new Error(response.status < 500 && data?.message ? data.message : t('Не удалось выполнить действие.'));
    }
    return data;
}

async function performAction(url) {
    pending.value = true;
    message.value = '';
    try {
        let data = await readResponse(url, 'POST');
        if (data.redirect === battle.value.urls.page) {
            // A server cooldown or a stale target can return us to the same battle.
            data = await readResponse(data.redirect, 'GET');
            if (data.battle && data.battle.nextRound === battle.value.nextRound) {
                data.battle.round ??= battle.value.round;
                data.battle.trainingHtml ||= battle.value.trainingHtml;
            }
        }
        if (data.redirect) {
            leaving = true;
            window.battleTarget = null;
            window.location.assign(data.redirect);
        } else {
            applyBattle(data.battle);
        }
    } catch (error) {
        leaving = false;
        message.value = error instanceof TypeError ? t('Не удалось выполнить действие.') : error.message;
    } finally {
        pending.value = false;
    }
}

function submitBattleAttack(battleId, monsterId, action) {
    const current = battle.value;
    if (pending.value || leaving || !current.urls.attack
        || current.id !== Number(battleId) || current.target?.id !== Number(monsterId)) return false;

    void performAction(current.urls.attack.replace('__ACTION__', encodeURIComponent(action)));
    return true;
}

function attack(action) {
    if (typeof window.parent.queueAttack === 'function') {
        window.parent.queueAttack(action);
        return;
    }

    if (window.parent.isCooldown || !window.battleTarget) return;
    const { battleId, monsterId } = window.battleTarget;
    if (submitBattleAttack(battleId, monsterId, action)) window.parent.startCooldown?.();
}

function exitAction(url) {
    if (!pending.value && !leaving && url) void performAction(url);
}

function receivePlayerStats(event) {
    if (event.source !== window.parent || event.origin !== window.location.origin || !player.value) return;
    const { hp, mp } = event.data ?? {};
    if (hp && mp) player.value = { ...player.value, hp, mp };
}

onMounted(() => {
    window.submitBattleAttack = submitBattleAttack;
    window.actionAttack = attack;
    window.addEventListener('message', receivePlayerStats);
    applyBattle(battle.value);
    // A fight may be opened by a form POST. Refresh the canonical GET URL later.
    if (battle.value.active && window.location.href !== battle.value.urls.page) {
        window.history.replaceState(window.history.state, '', battle.value.urls.page);
    }
});

onUnmounted(() => {
    delete window.submitBattleAttack;
    delete window.actionAttack;
    delete window.battleTarget;
    delete window.availableMoves;
    window.removeEventListener('message', receivePlayerStats);
});
</script>

<template>
    <div class="battle-layout">
        <div v-if="battle.active" class="battle-col-actions">
            <template v-if="battle.target">
                <p>
                    <u><b>{{ t('Раунд N') }} {{ battle.nextRound }}</b></u> —
                    <a :href="battle.target.url" @click="openFightInfo">{{ battle.target.name }}</a>
                    {{ battle.target.level }} ({{ battle.target.hp.current }}/{{ battle.target.hp.max }})
                </p>
                <BattleActions :spells="battle.spells" :player="player" :can-flee="Boolean(battle.urls.flee)"
                               :pending="pending" @attack="attack" @flee="exitAction(battle.urls.flee)" />
            </template>
            <p v-else><a :href="battle.urls.exit">{{ battle.noTargetLabel }}</a> »</p>
        </div>

        <div :class="battle.active ? 'battle-col-log' : 'battle-col-finished'">
            <div class="battle-message color-debuff" aria-live="polite">{{ message }}</div>
            <template v-if="battle.round">
                <p>
                    <u><b>{{ t('Раунд N') }} {{ battle.round.number }}</b></u>
                    <template v-if="battle.round.monster">
                        — <a :href="battle.round.monster.url" @click="openFightInfo">{{ battle.round.monster.name }}</a>
                        {{ battle.round.monster.level }}
                        <template v-if="battle.dead">({{ battle.round.monster.hp.current }}/{{ battle.round.monster.hp.max }})</template>
                    </template>
                </p>
                <div v-html="battle.round.html"></div>
            </template>
            <div v-if="battle.trainingHtml" v-html="battle.trainingHtml"></div>
            <template v-if="battle.dead">
                <p><span class="color-red">{{ t('Внимание!') }}</span> {{ t('Есть всего 30 минут, пока действует Возрождение! Сферы') }}
                    <span class="color-green">{{ t('многоразовые') }}</span></p>
                <p>{{ t('Теперь вы находитесь здесь:') }} <b>{{ battle.currentLocation }}</b></p>
            </template>
            <p v-if="!battle.active"><a id="finish-fight" :href="battle.urls.exit">{{ battle.exitLabel }}</a> »</p>
        </div>

        <aside v-if="battle.active" class="battle-col-participants">
            <BattleParticipants :battle="battle" :player="player" :pending="pending" @leave="exitAction(battle.urls.leave)" />
        </aside>
    </div>
</template>
