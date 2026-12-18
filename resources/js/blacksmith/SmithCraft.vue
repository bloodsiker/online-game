<script setup>
import { onBeforeUnmount, reactive } from 'vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import { t, money } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act', 'follow']);
const highlights = reactive({});
const winners = reactive({});
let timer, finish;
function animate(assembly, data) {
    if (!data.success || !data.crafted_share_item_id || !assembly.resultPool.length) return;
    const winner = assembly.resultPool.findIndex(item => Number(item.id) === Number(data.crafted_share_item_id));
    if (winner < 0) return;
    return new Promise(resolve => {
        finish = resolve;
        winners[assembly.id] = null;
        const total = assembly.resultPool.length * 4 + winner;
        let step = 0;
        function tick() {
            highlights[assembly.id] = assembly.resultPool[step % assembly.resultPool.length].id;
            if (step++ >= total) { winners[assembly.id] = data.crafted_share_item_id; finish = null; resolve(); return; }
            timer = setTimeout(tick, 35 + 220 * Math.pow(step / Math.max(1, total), 3));
        }
        tick();
    });
}
function assemble(assembly) {
    if (!assembly.canCraft || props.blocked) return;
    emit('act', props.page.assemblyUrl.replace('__item__', assembly.id), {}, data => animate(assembly, data));
}
onBeforeUnmount(() => { clearTimeout(timer); finish?.(); });
const infoUrl = id => props.page.shareInfoUrl.replace('__item__', id);
</script>
<template><div class="craft-layout">
    <nav class="craft-menu" :aria-label="t('Крафт')"><a v-for="tab in page.sidebar" :key="tab.key" :href="tab.url" :aria-current="page.section === tab.key ? 'page' : undefined" @click="emit('follow', $event, tab.url)">{{ tab.label }}</a></nav>
    <div class="craft-content"><table class="craft-container" border="0" cellspacing="0" cellpadding="0"><tbody>
        <tr><td width="10" height="10" class="common-inner-block-tl"></td><td height="10" class="common-inner-block-t"></td><td width="10" height="10" class="common-inner-block-tr"></td></tr>
        <tr><td class="common-inner-block-l"><img src="/main/images/blank.gif" width="10" alt=""></td><td class="common-inner-block-bg">
            <GoldFrame class="artifact-assembly craft-hint-frame"><p class="craft-hint">{{ t(page.section === 'craft' ? 'Выберите доступный рецепт и создайте предмет из собранных материалов.' : page.section === 'artifacts' ? 'Соберите все части, чтобы получить один случайный артефакт из списка.' : 'Каждая ступень усиливает собственные характеристики артефакта на 5%. Успех — 100%.') }}</p></GoldFrame>
            <div v-if="page.section === 'craft'" class="craft-grid">
                <div v-for="recipe in page.recipes" :key="recipe.recipeItemId" class="craft-card"><div class="craft-title">{{ recipe.isRandomResult ? t('Случайный предмет') : recipe.resultName }}<span class="craft-chance">{{ t('Шанс создания:') }} {{ recipe.chancePercent }}%</span></div>
                    <div class="craft-icons"><ItemIcon :id="recipe.recipeItemId" :enhancements="page.tooltips?.[recipe.recipeItemId]" :image="recipe.recipeImage" :name="recipe.recipeName" /><span class="craft-arrow">→</span><span v-if="recipe.isRandomResult" class="upgrade-icon random-result-icon">?</span><ItemIcon v-else :id="recipe.resultId" :image="recipe.resultImage" :name="recipe.resultName" /></div>
                    <div class="craft-names"><strong :style="{ color: recipe.recipeRarityColor }">{{ recipe.recipeName }}</strong><br><span style="color:#8d2616">{{ t('создаёт') }}</span><template v-if="recipe.isRandomResult"><div class="result-pool-list"><div v-for="item in recipe.resultPool" :key="item.id"><ItemIcon :id="item.id" :image="item.image" :name="item.name" :framed="false" /> {{ item.name }}</div></div></template><template v-else><br><strong :style="{ color: recipe.resultRarityColor }">{{ recipe.resultName }}</strong></template></div>
                    <div class="craft-requirements"><div class="requirements-title">{{ t('Требования для создания') }}</div><div class="requirement-items"><div v-for="item in recipe.ingredients" :key="item.id" class="requirement-item"><ItemIcon :id="item.id" :image="item.image" :name="item.name" :href="infoUrl(item.id)" :framed="false" /><span class="requirement-name">{{ item.name }}</span><span class="requirement-count" :class="item.active ? 'req-ok' : 'req-fail'">{{ item.availableCount }} / {{ item.requiredCount }}</span></div></div></div>
                    <form class="craft-action" method="post" :action="page.craftUrl.replace('__item__', recipe.recipeItemId)" @submit.prevent="!blocked && recipe.canCraft && emit('act', page.craftUrl.replace('__item__', recipe.recipeItemId))"><GameButton type="submit" label="Создать" :disabled="blocked || !recipe.canCraft" /></form>
                </div><div v-if="!page.recipes.length" class="empty-list">{{ t('Нет доступных рецептов.') }}</div>
            </div>
            <template v-else-if="page.section === 'artifacts'">
                <GoldFrame v-for="assembly in page.assemblies" :key="assembly.id" class="artifact-assembly"><div class="artifact-assembly__row"><div class="artifact-assembly__ingredients"><div v-for="item in assembly.ingredients" :key="item.id" class="artifact-assembly__ingredient" :class="{ 'is-missing': !item.active }"><ItemIcon :id="item.id" :image="item.image" :name="item.name" :href="infoUrl(item.id)" /><span class="artifact-assembly__count" :class="item.active ? 'req-ok' : 'req-fail'">{{ item.availableCount }} / {{ item.requiredCount }}</span></div></div><span class="artifact-assembly__equals">=</span>
                    <div class="artifact-assembly__result"><div class="artifact-assembly__result-preview"><ItemIcon v-if="assembly.resultMode === 'fixed' && assembly.resultPool.length === 1" :id="assembly.resultPool[0].id" :image="assembly.resultPool[0].image" :name="assembly.resultPool[0].name" /><span v-else class="upgrade-icon random-result-icon">?</span><div v-if="assembly.resultMode === 'fixed'" class="artifact-assembly__result-name" :style="{ color: assembly.rarityColor }">{{ assembly.resultPool[0]?.name }}</div><br v-else></div><GameButton label="Собрать" :disabled="blocked || !assembly.canCraft" @press="assemble(assembly)" /></div>
                </div><fieldset class="artifact-assembly__pool"><legend>{{ t('Возможные артефакты') }}</legend><div class="artifact-assembly__pool-items"><div v-for="item in assembly.resultPool" :key="item.id" class="artifact-assembly__pool-item" :class="{ 'is-highlighted': highlights[assembly.id] === item.id, 'is-winner': winners[assembly.id] === item.id }"><ItemIcon :id="item.id" :image="item.image" :name="item.name" :href="infoUrl(item.id)" /></div></div></fieldset></GoldFrame>
                <div v-if="!page.assemblies.length" class="empty-list">{{ t('Нет доступных сборок артефактов.') }}</div>
            </template>
            <template v-else>
                <GoldFrame v-for="artifact in page.artifactUpgrades" :key="artifact.id" class="artifact-assembly artifact-upgrade"><div class="artifact-upgrade__title" :style="{ color: artifact.color }">{{ artifact.name }}</div><div class="artifact-upgrade__equation">
                    <div class="artifact-upgrade__operand"><ItemIcon :id="artifact.id" :enhancements="page.tooltips?.[artifact.id]" :image="artifact.image" :name="artifact.name" /><span class="artifact-assembly__count">+{{ artifact.level }}</span></div><span class="artifact-upgrade__symbol">+</span>
                    <div class="artifact-upgrade__operand" :class="{ 'is-missing': artifact.donors < 1 }"><ItemIcon :id="`artifact_template_${artifact.shareId}`" :image="artifact.image" :name="artifact.name" :href="infoUrl(artifact.shareId)" /><span class="artifact-assembly__count" :class="artifact.donors > 0 ? 'req-ok' : 'req-fail'">{{ artifact.donors }} / 1 <span class="artifact-upgrade__note">(+0)</span></span></div>
                    <template v-for="material in artifact.materials" :key="material.id"><span class="artifact-upgrade__symbol">+</span><div class="artifact-upgrade__operand" :class="{ 'is-missing': material.available < material.needed }"><ItemIcon :id="`artifact_template_${material.id}`" :image="material.image" :name="material.name" :href="infoUrl(material.id)" /><span class="artifact-assembly__count" :class="material.available >= material.needed ? 'req-ok' : 'req-fail'">{{ material.available }} / {{ material.needed }}</span></div></template>
                    <span class="artifact-upgrade__symbol">=</span><div class="artifact-upgrade__operand"><ItemIcon :id="`artifact_preview_${artifact.id}`" :enhancements="page.tooltips?.[`artifact_preview_${artifact.id}`]" :image="artifact.image" :name="artifact.name" /><span class="artifact-assembly__count req-ok">+{{ artifact.nextLevel }}</span></div>
                    <div class="artifact-upgrade__action"><template v-if="!artifact.isMax"><form method="post" :action="page.actions.artifact_upgrade" @submit.prevent="!blocked && artifact.canUpgrade && emit('act', page.actions.artifact_upgrade, { item_id: artifact.id, expected_level: artifact.level })"><GameButton type="submit" :label="`${t('Заточить')} +${artifact.nextLevel}`" :disabled="blocked || !artifact.canUpgrade" /></form><div class="artifact-upgrade__price" :class="page.money >= artifact.gold ? 'req-ok' : 'req-fail'"><img src="/img/icon/m_game.gif" width="11" height="11" alt=""> {{ money(artifact.gold) }}</div></template><b v-else>{{ t('Достигнут максимальный уровень заточки.') }}</b></div>
                </div><fieldset class="artifact-assembly__pool"><legend>{{ t('Характеристики') }}</legend><div class="artifact-upgrade__stats"><div v-for="stat in artifact.stats" :key="stat.label" class="artifact-upgrade__stat"><span>{{ stat.label }}:</span><span class="artifact-upgrade__stat-values"><b>{{ stat.current }}{{ stat.suffix }}</b><span class="artifact-upgrade__stat-arrow">→</span><b class="grnn">{{ stat.next }}{{ stat.suffix }}</b></span></div></div></fieldset></GoldFrame>
                <div v-if="!page.artifactUpgrades.length" class="empty-list">{{ t('В рюкзаке нет артефактов с доступной заточкой.') }}</div>
            </template>
        </td><td class="common-inner-block-r"><img src="/main/images/blank.gif" width="10" alt=""></td></tr><tr><td width="10" height="10" class="common-inner-block-bl"></td><td height="10" class="common-inner-block-b"></td><td width="10" height="10" class="common-inner-block-br"></td></tr>
    </tbody></table></div>
</div></template>
