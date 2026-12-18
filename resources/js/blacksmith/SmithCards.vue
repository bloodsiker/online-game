<script setup>
import { computed, reactive } from 'vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import { money, t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act']);
const stages = reactive({});
const breaking = computed(() => props.page.kind === 'break');
function current(item) { return Math.min(stages[item.itemId] || 0, item.steps.length - 1); }
</script>
<template><p v-if="breaking" class="break-hint">{{ t('Разберите ненужный предмет и получите кристаллы.') }}</p><GoldFrame v-else class="craft-hint-frame"><p class="craft-hint">{{ t('Выберите вещь для повышения редкости. Заточка, камни и руны сохраняются.') }}</p></GoldFrame>
<div v-if="breaking" class="break-grid"><div v-for="item in page.items" :key="item.itemId" class="break-card">
    <div class="break-title">{{ item.name }}<span class="break-yield">{{ t('Результат:') }} {{ item.breakCrystal }} {{ t('шт.') }}</span></div>
    <div class="break-icons"><ItemIcon :id="item.itemId" :enhancements="page.tooltips?.[item.itemId]" :image="item.image" :name="item.name" /><span class="break-arrow">→</span><ItemIcon :id="page.crystal.id" :image="page.crystal.image" :name="page.crystal.name" /></div>
    <div class="break-names"><strong :style="{ color: item.rarityColor }">{{ item.name }}</strong><br><span style="color:#8d2616">{{ t('будет разобран на') }}</span><br><strong :style="{ color: page.crystal.color }">{{ page.crystal.name }}</strong></div>
    <div class="break-result"><div class="result-title">{{ t('Результат разборки') }}</div><div class="result-item"><ItemIcon :id="page.crystal.id" :image="page.crystal.image" :name="page.crystal.name" :framed="false" /><span class="result-details">{{ page.crystal.name }}<span class="result-count">{{ item.breakCrystal }} {{ t('шт.') }}</span></span></div><div class="break-warning">{{ t('Предмет будет уничтожен без возможности восстановления.') }}</div></div>
    <form class="break-action" method="post" :action="page.actions['break.perform']" @submit.prevent="emit('act', page.actions['break.perform'], { iid: item.itemId })"><GameButton type="submit" label="Разобрать" :disabled="blocked" /></form>
</div><div v-if="!page.items.length" class="empty-list"><b>{{ t('В рюкзаке нет предметов, доступных для разбора.') }}</b></div></div>
<div v-else class="upgrade-grid"><div v-for="item in page.items" :key="item.itemId" class="upgrade-card">
    <div v-if="item.steps.length > 1" class="upgrade-steps"><button type="button" class="upgrade-step-button" :disabled="current(item) === 0" @click="stages[item.itemId] = current(item) - 1">‹</button><span class="upgrade-step-progress">{{ t('Ступень') }} {{ current(item) + 1 }} / {{ item.steps.length }}</span><button type="button" class="upgrade-step-button" :disabled="current(item) === item.steps.length - 1" @click="stages[item.itemId] = current(item) + 1">›</button></div>
    <template v-for="(step, index) in item.steps" :key="index"><div v-if="index === current(item)" class="upgrade-stage active">
        <div class="upgrade-title">{{ step.targetName }}<span class="upgrade-level">{{ step.rarity }} → {{ step.targetRarity }}</span></div>
        <div class="upgrade-icons"><ItemIcon :id="index === 0 ? item.itemId : item.steps[index - 1].targetId" :enhancements="index === 0 ? page.tooltips?.[item.itemId] : undefined" :image="step.image" :name="step.name" :href="index === 0 ? page.infoUrl.replace('__item__', item.itemId) : page.shareInfoUrl.replace('__item__', item.steps[index - 1].targetId)" /><span class="upgrade-arrow">→</span><ItemIcon :id="step.targetId" :image="step.targetImage" :name="step.targetName" :href="page.shareInfoUrl.replace('__item__', step.targetId)" /></div>
        <div class="upgrade-names"><strong :style="{ color: step.rarityColor }">{{ step.name }}</strong><br><span style="color:#8d2616">{{ t('превратится в') }}</span><br><strong :style="{ color: step.targetRarityColor }">{{ step.targetName }}</strong></div>
        <div class="upgrade-requirements"><div class="requirements-title">{{ t('Требования для апгрейда') }}</div><div>{{ t('Монеты:') }} <span :class="page.money >= step.gold ? 'req-ok' : 'req-fail'">{{ money(page.money) }} / {{ money(step.gold) }}</span></div>
            <div v-if="step.materials.length" class="requirement-items"><div v-for="material in step.materials" :key="material.id" class="requirement-item"><ItemIcon :id="material.id" :image="material.image" :name="material.name" :href="page.shareInfoUrl.replace('__item__', material.id)" :framed="false" /><span class="requirement-name">{{ material.name }}</span><span class="requirement-count" :class="material.available >= material.needed ? 'req-ok' : 'req-fail'">{{ material.available }} / {{ material.needed }}</span></div></div><div v-else-if="step.gold === 0" class="req-ok">{{ t('Дополнительные ресурсы не требуются') }}</div>
        </div>
        <form v-if="index === 0" class="upgrade-action" method="post" :action="page.actions['rarity_upgrade.process']" @submit.prevent="emit('act', page.actions['rarity_upgrade.process'], { item_id: item.itemId })"><GameButton type="submit" label="Улучшить" :disabled="blocked || !step.canUpgrade" /></form><div v-else class="upgrade-next-hint">{{ t('Сначала улучшите предмет до предыдущей ступени.') }}</div>
    </div></template>
</div><div v-if="!page.items.length" class="empty-list"><b>{{ t('В рюкзаке нет вещей с настроенным апгрейдом редкости.') }}</b></div></div>
</template>
