<script setup>
import { computed, onMounted, onUnmounted, ref, shallowRef, watch } from 'vue';
import BattleActions from './BattleActions.vue';
import BattleParticipants from './BattleParticipants.vue';
import { openFightInfo, translate as t } from './battle-ui';

const props = defineProps({ initialBattle: { type: Object, required: true } });
const battle = shallowRef(props.initialBattle);
const player = shallowRef(battle.value.player);
const gameFrame = window.frameElement?.id === 'game-frame' ? window.frameElement : null;
const healthWarning = computed(() => {
    if (document.getElementById('battle-app')?.dataset.lowHealthWarning === '0') return null;
    const hp = player.value?.hp;
    if (!battle.value.active || battle.value.dead || !(hp?.current > 0) || !(hp.max > 0)) return null;

    const percent = hp.current * 100;
    if (percent <= hp.max * 15) return 'critical';
    return percent <= hp.max * 25 ? 'low' : null;
});
const message = ref(battle.value.message ?? '');
const pending = ref(false);
let leaving = false;
let announcedBattle = null;

function showHealthWarning() {
    if (healthWarning.value) {
        gameFrame?.setAttribute('data-health-warning', healthWarning.value);
    } else {
        clearHealthWarning();
    }
}

function clearHealthWarning() {
    gameFrame?.removeAttribute('data-health-warning');
}

watch(healthWarning, showHealthWarning, { flush: 'sync' });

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
    subscribeBattle();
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
            clearHealthWarning();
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

// Realtime: другие участники ударили / наложили эффект / вошли в бой — перечитываем состояние.
let battleChannel = null;
let channelName = null;
let refreshTimer = null;
let refreshing = false;
// Не чаще одного обновления в секунду на игрока: в групповом бою нагрузка растёт линейно, а не квадратично.
const REFRESH_MIN_INTERVAL = 1000;
let lastRefreshAt = 0;

function myUserId() {
    return battle.value.allies?.find((ally) => ally.me)?.id ?? null;
}

async function refreshFromServer() {
    const current = battle.value;
    if (!current.active || pending.value || leaving || refreshing) return;
    refreshing = true;
    lastRefreshAt = Date.now();
    try {
        // Лёгкий запрос: только HP и эффекты. Полную страницу берём, лишь если бой кончился или цель погибла.
        if (current.urls.state && current.target) {
            const light = (await readResponse(current.urls.state, 'GET')).battle;
            if (!light || pending.value || leaving || battle.value !== current) return;
            const target = light.active && light.enemies?.find((enemy) => enemy.id === current.target.id);
            if (target) {
                const myAlly = current.allies?.find((ally) => ally.me);
                applyBattle({
                    ...current,
                    target,
                    enemies: [target, ...light.enemies.filter((enemy) => enemy.id !== target.id)],
                    // Своё HP/MP точнее в текущем состоянии (с учётом статов) — его не трогаем.
                    allies: light.allies.map((ally) => (ally.me && myAlly ? { ...ally, hp: myAlly.hp, mp: myAlly.mp } : ally)),
                });
                return;
            }
        }

        const data = await readResponse(current.urls.page, 'GET');
        const next = data.battle;
        // Пока ждали ответ, игрок мог сам сделать ход — его ответ свежее.
        if (!next || pending.value || leaving || battle.value !== current) return;

        // Сервер выбирает цель случайно — сохраняем текущую цель игрока, если она жива.
        const keptTarget = current.target && next.enemies?.find((enemy) => enemy.id === current.target.id);
        applyBattle({
            ...next,
            target: next.active ? (keptTarget ?? next.target) : next.target,
            urls: keptTarget ? { ...next.urls, attack: current.urls.attack } : next.urls,
            round: current.round,
            trainingHtml: current.trainingHtml,
            message: current.message,
            player: next.player ?? current.player,
        });
    } catch {
        // Не критично: актуальные данные придут со следующим действием.
    } finally {
        refreshing = false;
    }
}

function onBattleUpdated(event) {
    if (event?.userId != null && event.userId === myUserId()) return;
    // Уже запланировано — этот сигнал заберёт то же обновление.
    if (refreshTimer) return;
    const wait = Math.max(250, lastRefreshAt + REFRESH_MIN_INTERVAL - Date.now());
    refreshTimer = window.setTimeout(() => {
        refreshTimer = null;
        if (refreshing) {
            onBattleUpdated();
            return;
        }
        void refreshFromServer();
    }, wait);
}

function subscribeBattle() {
    const nextName = battle.value.active ? `battle.${battle.value.id}` : null;
    if (nextName === channelName) return;
    if (battleChannel) {
        battleChannel.stopListening('.battle.updated', onBattleUpdated);
        window.Echo?.leave(channelName);
    }
    channelName = nextName;
    battleChannel = nextName && window.Echo ? window.Echo.private(nextName).listen('.battle.updated', onBattleUpdated) : null;
}

// Echo живёт в родительском окне: при уходе со страницы обязательно отписываемся,
// иначе родитель будет вызывать обработчик выгруженного iframe.
function unsubscribeBattle() {
    window.clearTimeout(refreshTimer);
    refreshTimer = null;
    if (battleChannel) {
        battleChannel.stopListening('.battle.updated', onBattleUpdated);
        window.Echo?.leave(channelName);
    }
    battleChannel = null;
    channelName = null;
}

function receivePlayerStats(event) {
    if (event.source !== window.parent || event.origin !== window.location.origin || !player.value) return;
    const { hp, mp, quiver_arrow_count: arrowCount } = event.data ?? {};
    if (hp) player.value = { ...player.value, hp, mp: mp ?? player.value.mp };
    if (player.value.arrowCount != null && Number.isInteger(arrowCount)) {
        player.value = { ...player.value, arrowCount };
        battle.value = { ...battle.value, player: player.value };
    }
}

onMounted(() => {
    window.submitBattleAttack = submitBattleAttack;
    window.actionAttack = attack;
    window.addEventListener('message', receivePlayerStats);
    window.addEventListener('pagehide', unsubscribeBattle);
    window.addEventListener('pagehide', clearHealthWarning);
    window.addEventListener('pageshow', showHealthWarning);
    applyBattle(battle.value);
    showHealthWarning();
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
    window.removeEventListener('pagehide', unsubscribeBattle);
    window.removeEventListener('pagehide', clearHealthWarning);
    window.removeEventListener('pageshow', showHealthWarning);
    clearHealthWarning();
    unsubscribeBattle();
});
</script>

<template>
    <div class="battle-layout" :data-health-warning="gameFrame ? null : healthWarning">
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
                <p v-if="battle.round.number > 0">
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
