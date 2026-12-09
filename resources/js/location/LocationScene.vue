<script setup>
import { computed, onMounted, onUnmounted, ref, shallowRef, watch } from 'vue';
import LocationFrame from './LocationFrame.vue';
import LocationVisualEffect from './LocationVisualEffect.vue';
import { publishLocation, updateContext } from './location-context';

const props = defineProps({
    initialScene: { type: Object, required: true },
    arrivalUrl: { type: String, required: true },
});

const scene = shallowRef(props.initialScene);
const bossNotice = ref('');
const healing = ref(false);
const moving = ref(false);
const visualEffect = computed(() => scene.value.visualEffect);
const backgroundEffect = computed(() => visualEffect.value?.placement === 'background');
const framedEffect = computed(() => visualEffect.value?.placement === 'image');
const effectHref = computed(() => {
    const structureId = visualEffect.value?.structure_id;
    if (!structureId || scene.value.hasBattle || moving.value) return null;

    return scene.value.structures.find(structure => structure.id === structureId)?.entryUrl ?? null;
});
const usesAnimatedImage = computed(() => ['bottomless_well', 'city_fountain', 'misty_gate', 'southern_gate'].includes(visualEffect.value?.preset));
const showLocationImage = computed(() => scene.value.image && !(backgroundEffect.value && usesAnimatedImage.value));
const t = window.gameTranslate;
const actionArrow = '/img/icon/users-arrow.gif';
const compassDirections = ['north', 'south', 'west', 'east', 'up', 'down'];
const directionSymbols = { up: '▲', down: '▼' };
const arrivalDirections = { north: 'с севера', south: 'с юга', east: 'с востока', west: 'с запада', up: 'сверху', down: 'снизу' };
const departureDirections = { north: 'на север', south: 'на юг', east: 'на восток', west: 'на запад', up: 'наверх', down: 'вниз' };

watch([scene, moving], ([{ hasBattle, moves, battleUrl, dungeonSessionId }, inTransit]) => {
    window.availableMoves = hasBattle || inTransit ? [] : Object.keys(moves).filter(direction => moves[direction].available);
    document.body.dataset.soundBattle = hasBattle ? (battleUrl || '').split('/').at(-1) : '';
    document.body.dataset.soundDungeon = dungeonSessionId || '';
}, { immediate: true, flush: 'sync' });

function move(direction) {
    if (typeof parent.queueMove === 'function') {
        parent.queueMove(direction);
        return;
    }
    if (typeof parent.queueAction === 'function' && typeof parent.goTo === 'function') {
        parent.queueAction(() => {
            if (parent.goTo(direction) !== false) parent.startCooldown(parent.moveCooldownDuration || null);
        });
        return;
    }
    travelToLocation(scene.value.moves[direction].url);
}

function goThroughGate(url) {
    if (typeof parent.navigateGameAction === 'function') {
        parent.navigateGameAction(url);
        return;
    }
    travelToLocation(url);
}

function useGameAction(url) {
    if (typeof parent.navigateGameAction === 'function') {
        parent.navigateGameAction(url);
        return;
    }
    window.GameActionRequest.submit(url);
}

function openInfo(event, height) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', `width=730,height=${height},resizable=yes,scrollbars=yes`);
}

async function heal(url) {
    if (healing.value || moving.value) return;
    healing.value = true;
    const fallback = t('Не удалось восстановить здоровье.');
    try {
        const response = await window.GameActionRequest.request(url, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || fallback);

        parent.sendToFrame?.('character-frame', { hp: data.hp, mp: data.mp });
        parent.openGameMessageModal?.({ title: t('Целительный фонтан'), message: data.message });
    } catch (error) {
        parent.showErrorIframe?.(error.message || fallback);
    } finally {
        healing.value = false;
    }
}

const requests = new AbortController();
let refreshTask;
let refreshQueued = false;
let channel;
let channelName;

function applyScene(next) {
    scene.value = next;
    (window.top.GameAudio || window.GameAudio)?.syncContext?.(document);
}

function travelToLocation(url) {
    if (requests.signal.aborted || moving.value || scene.value.hasBattle || healing.value) return false;
    moving.value = true;
    performTravel(url).finally(() => {
        moving.value = false;
        if (refreshQueued && !requests.signal.aborted) refreshScene();
    });

    return true;
}

async function performTravel(url) {
    try {
        await refreshTask;
        if (requests.signal.aborted || scene.value.hasBattle) return;

        const response = await window.GameActionRequest.request(url, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            signal: requests.signal,
            refreshWhenIdle: true,
        });
        const data = await response.json();
        if (data.redirect_url) {
            const destination = window.GameActionRequest.sameOriginUrl(data.redirect_url);
            if (!destination) throw new Error('Invalid location redirect');
            requests.abort();
            window.location.assign(destination.href);
            return;
        }
        if (!response.ok || data.reload || !data.scene) throw new Error('Location response unavailable');

        const changed = scene.value.locationId !== data.scene.locationId;
        if (changed) {
            unsubscribe();
            bossNotice.value = '';
            refreshQueued = false;
        }
        history.replaceState(null, '', props.arrivalUrl);
        applyScene(data.scene);
        if (changed) subscribe();
        updateContext(data.contextHtml, props.arrivalUrl);
        publishLocation(data.scene);
        if (changed) window.dispatchEvent(new CustomEvent('location-scene:arrived'));
        if (data.message) parent.showErrorIframe?.(data.message);
    } catch {
        if (!requests.signal.aborted) {
            requests.abort();
            window.location.replace(props.arrivalUrl);
        }
    }
}

function refreshScene() {
    if (refreshTask || moving.value) {
        refreshQueued = true;
        return;
    }
    refreshQueued = false;
    refreshTask = readScene().finally(() => {
        refreshTask = undefined;
        if (refreshQueued && !moving.value && !requests.signal.aborted) refreshScene();
    });
}

async function readScene() {
    try {
        const response = await fetch(window.location.href, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
            signal: requests.signal,
            priority: 'low',
        });
        if (!response.ok) throw new Error('Location request failed');
        const next = await response.json();
        if (next.reload || next.locationId !== scene.value.locationId) throw new Error('Location changed');

        applyScene(next);
    } catch {
        if (!requests.signal.aborted) {
            requests.abort();
            window.location.reload();
        }
    }
}

function bossMoved(event) {
    const name = event.names?.[document.documentElement.lang] || event.names?.ru || '';
    if (event.type === 'arrived') {
        const direction = arrivalDirections[event.direction];
        bossNotice.value = direction
            ? t(':name приближается :from', { name, from: t(direction) })
            : t(':name появляется', { name });
    } else {
        const direction = departureDirections[event.direction];
        bossNotice.value = direction
            ? t(':name уходит :to', { name, to: t(direction) })
            : t(':name уходит', { name });
    }
    refreshScene();
}

function subscribe() {
    channelName = `location.${scene.value.locationId}`;
    channel = window.Echo?.channel(channelName);
    channel?.listen('.boss.moved', bossMoved);
}

function unsubscribe() {
    channel?.stopListening('.boss.moved', bossMoved);
    if (channel && channelName) window.Echo?.leaveChannel?.(channelName);
    channel = undefined;
    channelName = undefined;
}

onMounted(() => {
    window.travelToLocation = travelToLocation;
    updateContext(null, props.arrivalUrl);
    publishLocation(scene.value);
    document.addEventListener('click', event => {
        if (moving.value) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, { capture: true, signal: requests.signal });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', subscribe, { once: true, signal: requests.signal });
    } else {
        subscribe();
    }
    window.addEventListener('pagehide', unsubscribe, { signal: requests.signal });
    window.addEventListener('pageshow', event => {
        if (event.persisted && !channel) subscribe();
    }, { signal: requests.signal });
});

onUnmounted(() => {
    delete window.travelToLocation;
    unsubscribe();
    requests.abort();
});
</script>

<template>
    <div id="boss-notice" role="status" :class="{ 'boss-notice-visible': bossNotice }">{{ bossNotice }}</div>

    <div class="location-scene" :class="{ 'location-scene--background': backgroundEffect }" :aria-busy="moving">
        <LocationVisualEffect v-if="backgroundEffect" :effect="visualEffect" :image="scene.image" :name="scene.name" :href="effectHref" />
        <LocationFrame v-if="showLocationImage || (framedEffect && visualEffect.preset === 'holiday_tree')" class="location-image">
            <LocationVisualEffect v-if="framedEffect && usesAnimatedImage"
                                  :effect="visualEffect" :image="scene.image" :name="scene.name" />
            <div v-else-if="framedEffect && visualEffect.preset === 'holiday_tree'" class="location-picture-effect"
                 :class="{ 'location-picture-effect--empty': !scene.image }">
                <img v-if="scene.image" :src="scene.image" :alt="scene.name">
                <LocationVisualEffect :effect="visualEffect" :name="scene.name" :href="effectHref" />
            </div>
            <img v-else :src="scene.image" :alt="scene.name">
        </LocationFrame>
        <div class="location-description">{{ scene.description }}</div>
        <div v-for="warning in scene.warnings || []" :key="warning" class="location-warning color-red" role="note">
            <b>{{ t('Внимание!') }}</b> {{ warning }}
        </div>

        <div id="location-dynamic">
            <div v-if="scene.hasBattle" class="battle-description">
                <p><b class="color-red">{{ t('ВНИМАНИЕ!') }}</b> <b>{{ t('Вы атакованы!') }}</b></p>
                <p><a id="attack" :href="scene.battleUrl">{{ t('Продолжить') }}</a> »</p>
            </div>

            <template v-else>
                <div v-if="scene.monsters.length" class="battle-description">
                    <div v-for="(monster, index) in scene.monsters" :key="monster.id">
                        <a :href="monster.infoUrl" class="color-red" :class="{ b: monster.isBoss }"
                           @click="openInfo($event, 800)">{{ monster.name }}</a>
                        [<a :href="monster.attackUrl" :id="index === 0 ? 'weapon-attack' : undefined"
                            :title="index === 0 ? t('Атаковать первого монстра (Q)') : undefined"
                            @click.prevent="useGameAction(monster.attackUrl)">{{ t('атаковать') }}</a>]
                    </div>
                </div>

                <div v-for="npc in scene.npcs" :key="npc.id">
                    <a v-if="npc.infoUrl" :href="npc.infoUrl" class="color-red"
                       @click="openInfo($event, 650)">{{ npc.name }}</a>
                    <span v-else class="color-red">{{ npc.name }}</span>
                    [<a :href="npc.talkUrl">{{ t('говорить') }}</a>]
                </div>

                <div class="side-move">
                    <div class="compass-wrap">
                        <div class="compass">
                            <template v-for="direction in compassDirections" :key="direction">
                                <button v-if="scene.moves[direction]?.available" type="button"
                                        :id="scene.moves[direction].elementId || `move-${direction}`"
                                        :class="['compass-dir', `compass-dir-${direction}`]"
                                        :title="t(scene.moves[direction].label)" :aria-label="t(scene.moves[direction].label)"
                                        @click="$event.detail && $event.currentTarget.blur(); move(direction)">{{ directionSymbols[direction] || t(scene.moves[direction].label) }}</button>
                                <span v-else-if="scene.moves[direction]" :class="['compass-dir', `compass-dir-${direction}`, 'compass-disabled']"
                                      :title="t(scene.moves[direction].label)">{{ directionSymbols[direction] || t(scene.moves[direction].label) }}</span>
                            </template>
                        </div>
                        <a id="take-item" :href="scene.takeItemsUrl" class="compass-search">
                            {{ t('Искать здесь') }}<template v-if="scene.itemsOnLocationCount"> ({{ scene.itemsOnLocationCount }})</template> »
                        </a>
                    </div>

                    <LocationFrame v-if="scene.structures.length || scene.gateActions.length" class="location-structures">
                        <div v-for="gate in scene.gateActions" :key="gate.url" class="structures">
                            <span class="butt1 pointer"><span><a :href="gate.url" class="button"
                                @click.prevent="goThroughGate(gate.url)">{{ gate.label }}</a></span></span>
                        </div>
                        <template v-for="(structure, index) in scene.structures" :key="structure.entryUrl">
                            <div v-if="index > 0" class="rep-divider" aria-hidden="true"></div>
                            <div class="structures">
                                <span class="butt1 pointer"><span>
                                    <button v-if="structure.isHeal" type="button" class="butt1 shop" :disabled="healing"
                                            @click="heal(structure.entryUrl)">{{ structure.name }}</button>
                                    <a v-else :href="structure.entryUrl" class="button shop">{{ structure.name }}</a>
                                </span></span>
                                <ul v-if="structure.actions.length">
                                    <li v-for="action in structure.actions" :key="`${action.url}:${action.label}`">
                                        <a v-if="action.isHeal" :href="action.url" class="actions" :aria-disabled="healing || undefined" @click.prevent="heal(action.url)">
                                            <img :src="actionArrow" alt="">{{ action.label }}
                                        </a>
                                        <a v-else :href="action.url" class="actions"><img :src="actionArrow" alt="">{{ action.label }}</a>
                                    </li>
                                </ul>
                            </div>
                        </template>
                    </LocationFrame>
                </div>
            </template>
        </div>
    </div>
</template>

<style scoped>
.location-scene--background { isolation: isolate; }
.location-picture-effect { position: relative; }
.location-picture-effect--empty { aspect-ratio: 1; }
</style>
