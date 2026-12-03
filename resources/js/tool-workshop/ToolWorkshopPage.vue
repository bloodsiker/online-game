<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, onUpdated, reactive, ref, shallowRef } from 'vue';

const props = defineProps({ page: { type: Object, required: true }, message: String, error: String, success: Boolean });
const page = shallowRef(props.page);
const notice = ref(props.error || props.message || '');
const noticeError = ref(Boolean(props.error || (props.page.kind === 'upgrade' && props.message && !props.success)));
const busy = ref(false);
const activeStages = reactive({});
const craftNotices = reactive({});
const isUpgrade = computed(() => page.value.kind === 'upgrade');
// Вертикальные вкладки групп рецептов (как «Крафт» в кузне): выбранная группа сохраняется между обновлениями страницы.
const selectedGroup = ref(null);
const recipeGroups = computed(() => page.value.recipeGroups ?? []);
const activeGroup = computed(() => recipeGroups.value.some(group => group.key === selectedGroup.value)
    ? selectedGroup.value
    : (recipeGroups.value[0]?.key ?? null));
const visibleRecipes = computed(() => (activeGroup.value === null
    ? (page.value.recipes ?? [])
    : (page.value.recipes ?? []).filter(recipe => (recipe.groupKey ?? '') === activeGroup.value)));
let currentUrl = window.location.href;

window.itemTooltip = page.value.tooltips ?? {};

function money(value) {
    return String(value ?? 0).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

function moneyAvailable(cost) {
    return Number(page.value.money) >= Number(cost);
}

function itemInfoUrl(id, owned = false) {
    const template = owned ? page.value.itemInfoUserUrlTemplate : page.value.itemInfoShareUrlTemplate;
    return template.replace('__item__', encodeURIComponent(id));
}

function showItemTooltip(event) {
    if (typeof showItemInfo === 'function') showItemInfo(event.currentTarget, event, 2);
}

function hideItemTooltip() {
    window.hideItemTooltip?.();
}

function openInfo(url) {
    window.open(url, '', 'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');
}

function follow(event, url) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
    event.preventDefault();
    navigate(url, true);
}

async function read(url) {
    const response = await fetch(url, {
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data?.kind) {
        if (response.status === 401 || response.status === 419) window.gameSessionGuard?.check();
        throw new Error(data?.message || 'Не удалось загрузить мастерскую.');
    }

    hideItemTooltip();
    page.value = data;
    window.itemTooltip = data.tooltips ?? {};
    for (const key of Object.keys(activeStages)) delete activeStages[key];
}

async function navigate(url, push) {
    if (busy.value) return;
    const target = new URL(url, window.location.href);
    if (target.origin !== window.location.origin) return;

    busy.value = true;
    try {
        await read(target.href);
        currentUrl = target.href;
        if (push) window.history.pushState(null, '', currentUrl);
        else window.history.replaceState(null, '', currentUrl);
        notice.value = '';
        noticeError.value = false;
    } catch (error) {
        notice.value = error.message;
        noticeError.value = true;
    } finally {
        busy.value = false;
    }
}

function onPopState() {
    navigate(window.location.href, false);
}

async function mutate(url, body, actionKind, contextId = null) {
    if (busy.value) return;
    busy.value = true;
    notice.value = '';
    try {
        const response = await window.GameActionRequest.request(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body: new URLSearchParams(body),
            cache: 'no-store',
            refreshWhenIdle: true,
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || !data?.page) {
            const firstError = data?.errors && Object.values(data.errors).flat()[0];
            throw new Error(firstError || data?.message || 'Не удалось выполнить действие.');
        }

        page.value = data.page;
        window.itemTooltip = data.page.tooltips ?? {};
        window.parent.sendToFrame?.('character-frame', {
            money: data.page.money,
            diamond: data.page.diamonds,
        }, window.location.origin);
        if (actionKind === 'craft' && contextId !== null) {
            craftNotices[contextId] = { message: data.message || '', success: Boolean(data.success) };
            notice.value = '';
        } else {
            notice.value = data.message || '';
            noticeError.value = !data.success;
        }
        for (const key of Object.keys(activeStages)) delete activeStages[key];

        if (actionKind === 'upgrade' && data.message) window.parent.showErrorIframe?.(data.message);
    } catch (error) {
        if (actionKind === 'craft' && contextId !== null) {
            craftNotices[contextId] = { message: error.message, success: false };
        } else {
            notice.value = error.message;
            noticeError.value = true;
        }
        if (actionKind === 'upgrade') window.parent.showErrorIframe?.(error.message);
    } finally {
        busy.value = false;
    }
}

function craftUrl(recipe) {
    const url = new URL(page.value.craftUrlTemplate.replace('__recipe__', recipe.id), window.location.href);
    url.searchParams.set('tab', page.value.activeTab);
    if (page.value.show === 'all') url.searchParams.set('show', 'all');
    return url.href;
}

function craft(recipe) {
    if (busy.value || !recipe.canCraft || page.value.show === 'all') return;
    mutate(craftUrl(recipe), {}, 'craft', recipe.id);
}

function upgrade(item) {
    if (busy.value || !item.steps[0]?.canUpgrade) return;
    mutate(page.value.upgradeUrl, { item_id: item.itemId }, 'upgrade');
}

function activeStepIndex(item) {
    const index = activeStages[item.itemId] ?? 0;
    return Math.max(0, Math.min(index, item.steps.length - 1));
}

function setActiveStep(item, index) {
    activeStages[item.itemId] = Math.max(0, Math.min(index, item.steps.length - 1));
}

function equalizeRequirements() {
    const requirements = Array.from(document.querySelectorAll('.upgrade-stage.active .upgrade-requirements'));
    requirements.forEach((element) => { element.style.height = ''; });
    if (requirements.length === 0) return;
    const maxHeight = Math.max(...requirements.map((element) => element.offsetHeight));
    requirements.forEach((element) => { element.style.height = `${maxHeight}px`; });
}

onMounted(() => {
    window.addEventListener('popstate', onPopState);
    if (props.page.kind === 'upgrade' && props.message) window.parent.showErrorIframe?.(props.message);
    nextTick(equalizeRequirements);
});
onUpdated(() => nextTick(equalizeRequirements));
onBeforeUnmount(() => window.removeEventListener('popstate', onPopState));
</script>

<template>
    <table class="tool-workshop-frame" width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" :aria-busy="busy">
        <tbody>
        <tr height="22">
            <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
            <td class="tbl-shp-sml tt" valign="top" align="left">
                <table class="tool-workshop-tabs" border="0" cellspacing="0" cellpadding="0" width="100%"><tbody><tr height="21">
                    <template v-for="tab in page.tabs" :key="tab.key">
                        <td width="19"><img :src="`/img/bg/btn/btn-left${tab.key === page.activeTab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
                        <td align="center" :width="tab.width" :style="{ backgroundImage: `url(/img/bg/btn/btn-cent${tab.key === page.activeTab ? 2 : 1}.gif)` }">
                            <a :href="tab.route" :class="tab.key === page.activeTab ? 'btn_2' : 'btn_1'" @click="follow($event, tab.route)">{{ tab.label }}</a>
                        </td>
                        <td width="19"><img :src="`/img/bg/btn/btn-right${tab.key === page.activeTab ? 2 : 1}.gif`" width="19" height="21" alt=""></td>
                    </template>
                    <td class="tabs-spacer"></td>
                    <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
                    <td width="2%" align="center" class="tool-workshop-exit"><a :href="page.exitUrl" class="btn_1">Выход</a></td>
                    <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
                </tr></tbody></table>
            </td>
            <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
        </tr>
        <tr>
            <td class="tbl-shp-sides ls">&nbsp;</td>
            <td class="tbl-usi_bg tool-workshop-content" valign="top">
                <table class="coll brd2-all bg_l p10h p2v upgrade-summary" width="100%"><tbody><tr>
                    <td align="left"><b>Мастерская инструментов:</b> {{ page.activeTabLabel }}</td>
                    <td align="right" class="tool-workshop-currency">
                        <b>Монеты:</b> <b class="redd"><img src="/img/icon/m_game.gif" width="11" height="11" align="absmiddle" alt=""> {{ money(page.money) }}</b>
                        &nbsp;&nbsp;<b>Бриллианты:</b> <b class="redd"><img src="/img/icon/m_dmd.gif" width="11" height="11" align="absmiddle" alt=""> {{ money(page.diamonds) }}</b>
                    </td>
                </tr></tbody></table>

                <div v-if="notice && !isUpgrade" class="message" :class="{ error: noticeError }" role="status" aria-live="polite">{{ notice }}</div>

                <div v-if="!isUpgrade" class="tool-recipes">
                    <div class="recipe-filter"><table border="0" cellspacing="0" cellpadding="0" align="center"><tbody><tr height="22">
                        <template v-for="filter in [{ key: 'learned', label: 'Изученные рецепты', url: page.filter.learnedUrl }, { key: 'all', label: 'Все рецепты', url: page.filter.allUrl }]" :key="filter.key">
                            <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                            <td align="center" class="tbl-usi-hdr mbg"><a :href="filter.url" :class="`tbl-shp_menu-link_${page.show === filter.key ? 'act' : 'inact'}`" :style="{ color: '#FFE9BA', textDecoration: page.show === filter.key ? 'underline' : 'none' }" @click="follow($event, filter.url)">{{ filter.label }}</a></td>
                            <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                        </template>
                    </tr></tbody></table></div>

                    <div v-if="page.recipes.length" class="recipe-layout">
                    <nav v-if="recipeGroups.length > 1" class="recipe-menu" aria-label="Группы рецептов">
                        <a v-for="group in recipeGroups" :key="group.key" href="#" :aria-current="group.key === activeGroup ? 'page' : undefined"
                           @click.prevent="selectedGroup = group.key">{{ group.label }}</a>
                    </nav>
                    <div class="recipe-list"><table class="recipe-container" border="0" cellspacing="0" cellpadding="0"><tbody>
                        <tr><td width="10" height="10" class="common-inner-block-tl"></td><td height="10" class="common-inner-block-t"></td><td width="10" height="10" class="common-inner-block-tr"></td></tr>
                        <tr><td class="common-inner-block-l"><img src="/main/images/blank.gif" width="10" alt=""></td><td class="common-inner-block-bg">
                        <table v-for="recipe in visibleRecipes" :key="recipe.id" class="coll w100 p10h p2v brd2-all recipe-table"><tbody><tr class="bg_l"><td>
                            <div class="collections-title">
                                <b class="collection-name"><a :href="itemInfoUrl(recipe.recipeItemId)" :style="{ color: recipe.nameColor }" @click.prevent="openInfo(itemInfoUrl(recipe.recipeItemId))">{{ recipe.name }}</a></b>&nbsp;&nbsp;
                                <b class="collection-status" :class="{ disabled: !recipe.canCraft }">{{ recipe.professionName }}: {{ recipe.currentLevel }} ур. / требуется {{ recipe.requiredLevel }} ур.<template v-if="recipe.learned === false"> · рецепт не изучен</template></b>
                                &nbsp;&nbsp;<b :style="{ color: recipe.successChance >= 100 ? '#339900' : (recipe.successChance >= 75 ? '#cc8400' : '#cc3300') }">Шанс успеха: {{ recipe.successChance }}%</b>
                            </div>
                            <span class="collections-divider"></span>
                            <div class="collections-body"><table><tbody><tr>
                                <td><span v-for="ingredient in recipe.ingredients" :key="ingredient.id" class="collection-slot" :class="{ active: ingredient.enough }">
                                    <span class="collection-slot__img" :class="{ grayscale: !ingredient.enough }" :data-id="ingredient.id" @mouseenter="showItemTooltip" @mouseleave="hideItemTooltip">
                                        <a :href="itemInfoUrl(ingredient.id)" @click.prevent="openInfo(itemInfoUrl(ingredient.id))"><img :src="ingredient.image" :alt="ingredient.name"></a>
                                    </span>
                                    <span class="collection-slot__qty"><b class="collection-slot__qty-current">{{ ingredient.available }}</b>/{{ ingredient.required }}</span>
                                </span></td>
                                <td><b class="collection-ico" style="color:rgb(149, 92, 74);">=</b></td>
                                <td><div class="collection-slot collection-slot--result">
                                    <div class="collect-result-row">
                                        <span class="collection-slot__img" :data-id="recipe.resultId" @mouseenter="showItemTooltip" @mouseleave="hideItemTooltip"><a :href="itemInfoUrl(recipe.resultId)" @click.prevent="openInfo(itemInfoUrl(recipe.resultId))"><img :src="recipe.resultImage" :alt="recipe.resultName"></a></span>
                                        <div v-if="craftNotices[recipe.id]" class="craft-notice" :class="craftNotices[recipe.id].success ? 'craft-notice--success' : 'craft-notice--failure'" role="status" aria-live="polite">{{ craftNotices[recipe.id].message }}</div>
                                    </div>
                                    <form v-if="page.show !== 'all'" class="collect-btn" @submit.prevent="craft(recipe)"><b class="butt2 pointer" :class="{ disabled: !recipe.canCraft || busy }"><b><input type="submit" value="Создать" style="width:45px" :disabled="!recipe.canCraft || busy"></b></b></form>
                                    <span class="collection-slot__qty"><b class="collection-slot__qty-current">×{{ recipe.resultCount || 1 }}</b></span>
                                </div></td>
                            </tr></tbody></table></div>
                        </td></tr></tbody></table>
                        </td><td class="common-inner-block-r"><img src="/main/images/blank.gif" width="10" alt=""></td></tr>
                        <tr><td width="10" height="10" class="common-inner-block-bl"></td><td height="10" class="common-inner-block-b"></td><td width="10" height="10" class="common-inner-block-br"></td></tr>
                    </tbody></table></div>
                    </div>
                    <div v-else class="empty-list"><b>Нет изученных рецептов. Используйте книгу рецепта из рюкзака.</b></div>
                </div>

                <div v-else>
                    <div v-if="notice" class="message" :class="{ success: !noticeError, error: noticeError }" role="status" aria-live="polite">{{ notice }}</div>
                    <div class="upgrade-hint">{{ page.upgradeHint }}</div>
                    <div class="upgrade-grid">
                        <div v-for="item in page.items" :key="item.itemId" class="upgrade-card">
                            <div v-if="item.steps.length > 1" class="upgrade-steps">
                                <button type="button" class="upgrade-step-button" :disabled="activeStepIndex(item) === 0" aria-label="Предыдущая ступень" @click="setActiveStep(item, activeStepIndex(item) - 1)">‹</button>
                                <span class="upgrade-step-progress">Ступень {{ activeStepIndex(item) + 1 }} / {{ item.steps.length }}</span>
                                <button type="button" class="upgrade-step-button" :disabled="activeStepIndex(item) === item.steps.length - 1" aria-label="Следующая ступень" @click="setActiveStep(item, activeStepIndex(item) + 1)">›</button>
                            </div>
                            <div v-for="(step, stepIndex) in item.steps" :key="`${item.itemId}-${stepIndex}`" class="upgrade-stage" :class="{ active: stepIndex === activeStepIndex(item) }">
                                <div class="upgrade-title">{{ step.targetName }}<span class="upgrade-level">{{ step.rarity }} → {{ step.targetRarity }}</span></div>
                                <div class="upgrade-icons">
                                    <a class="upgrade-icon" :href="itemInfoUrl(stepIndex === 0 ? item.itemId : item.steps[stepIndex - 1].targetId, stepIndex === 0)" :data-id="stepIndex === 0 ? item.itemId : item.steps[stepIndex - 1].targetId" @mouseenter="showItemTooltip" @mouseleave="hideItemTooltip" @click.prevent="openInfo(itemInfoUrl(stepIndex === 0 ? item.itemId : item.steps[stepIndex - 1].targetId, stepIndex === 0))"><img :src="step.image" :alt="step.name"></a>
                                    <span class="upgrade-arrow">→</span>
                                    <a class="upgrade-icon" :href="itemInfoUrl(step.targetId)" :data-id="step.targetId" @mouseenter="showItemTooltip" @mouseleave="hideItemTooltip" @click.prevent="openInfo(itemInfoUrl(step.targetId))"><img :src="step.targetImage" :alt="step.targetName"></a>
                                </div>
                                <div class="upgrade-names"><strong :style="{ color: step.rarityColor }">{{ step.name }}</strong><br><span style="color:#8d2616">превратится в</span><br><strong :style="{ color: step.targetRarityColor }">{{ step.targetName }}</strong></div>
                                <div class="upgrade-requirements">
                                    <div class="requirements-title">Требования для апгрейда</div>
                                    <div>Монеты: <span :class="moneyAvailable(step.gold) ? 'req-ok' : 'req-fail'">{{ money(page.money) }} / {{ money(step.gold) }}</span></div>
                                    <div v-if="step.materials.length" class="requirement-items">
                                        <div v-for="material in step.materials" :key="material.id" class="requirement-item" :title="material.name" :data-id="material.id" @mouseenter="showItemTooltip" @mouseleave="hideItemTooltip" @click="openInfo(itemInfoUrl(material.id))">
                                            <img :src="material.image" :alt="material.name"><span class="requirement-name">{{ material.name }}</span><span class="requirement-count" :class="material.available >= material.needed ? 'req-ok' : 'req-fail'">{{ material.available }} / {{ material.needed }}</span>
                                        </div>
                                    </div>
                                    <div v-else-if="step.gold === 0" class="req-ok no-materials">Дополнительные ресурсы не требуются</div>
                                </div>
                                <form v-if="stepIndex === 0" class="upgrade-action" @submit.prevent="upgrade(item)"><span class="butt1 pointer" :class="{ disabled: !step.canUpgrade || busy }"><span><input type="submit" value="Улучшить" class="grnn" :disabled="!step.canUpgrade || busy"></span></span></form>
                                <div v-else class="upgrade-next-hint">Сначала улучшите предмет до предыдущей ступени.</div>
                            </div>
                        </div>
                        <div v-if="page.items.length === 0" class="empty-list"><b>{{ page.emptyMessage }}</b></div>
                    </div>
                </div>
            </td>
            <td class="tbl-shp-sides rs">&nbsp;</td>
        </tr>
        <tr height="18"><td width="20" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb">&nbsp;</td><td width="20" class="tbl-shp-sml rb"><b></b></td></tr>
        </tbody>
    </table>
</template>
