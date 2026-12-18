<script setup>
import { computed, ref, watch } from 'vue';
import SmithList from './SmithList.vue';
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import GameModal from '../shared/GameModal.vue';
import { t } from '../shop/display.js';
const props = defineProps({ page: Object, blocked: Boolean });
const emit = defineEmits(['act']);
const sourceId = ref(null), targetId = ref(null), resourceId = ref(null), confirming = ref(false);
const source = computed(() => props.page.sourceItems.find(entry => entry.id === sourceId.value));
const targets = computed(() => props.page.targetItems.filter(entry => !source.value || entry.compatibilityKey === source.value.compatibilityKey));
const target = computed(() => targets.value.find(entry => entry.id === targetId.value));
const resource = computed(() => props.page.transgressors.find(entry => entry.shareItemId === resourceId.value));
watch(sourceId, () => targetId.value = null);
watch(() => props.page, () => { sourceId.value = targetId.value = resourceId.value = null; });
function submit() { if (!source.value || !target.value || !resource.value || props.blocked) return; confirming.value = false; emit('act', props.page.actions['upgrade_transfer.process'], { source_item_id: sourceId.value, target_item_id: targetId.value, transgressor_share_item_id: resourceId.value }); }
</script>
<template><GoldFrame class="craft-hint-frame"><p class="craft-hint">{{ t('Правило: одинаковый тип и слот экипировки. Выберите Трансгрессор подходящей редкости. При неудаче исходная заточка будет полностью потеряна.') }}</p></GoldFrame>
<table width="100%" border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top">
    <td width="35%"><SmithList title="Откуда переносим" :items="page.sourceItems" :selected="sourceId" :blocked="blocked" @select="sourceId = $event"><template #default="{ entry }"><span :style="{ color: entry.rarityColor }">{{ entry.name }}</span> <span class="transfer-level">+{{ entry.level }}</span><br><span class="transfer-slot-label">{{ entry.typeLabel }} · {{ entry.slotLabel }}</span></template></SmithList></td><td width="10"></td>
    <td width="30%"><GoldFrame title="Перенос"><div class="transfer-center">
        <div class="transfer-preview"><template v-if="source"><ItemIcon :id="source.id" :enhancements="page.tooltips?.[source.id]" :image="source.image" :name="source.name" class="transfer-icon-frame" /><br>{{ source.name }} <b class="transfer-level">+{{ source.level }}</b></template><span v-else style="color:#888">{{ t('Выберите исходный предмет') }}</span></div>
        <div class="transfer-arrow">↓</div><div class="transfer-preview"><template v-if="target"><ItemIcon :id="target.id" :enhancements="page.tooltips?.[target.id]" :image="target.image" :name="target.name" class="transfer-icon-frame" /><br>{{ target.name }}</template><span v-else style="color:#888">{{ t('Выберите новый предмет') }}</span></div>
        <div class="transfer-required"><b>{{ t('Выберите Трансгрессор:') }}</b><div v-for="entry in page.transgressors" :key="entry.shareItemId" class="transgressor-option" :class="{ selected: resourceId === entry.shareItemId }" @click="!blocked && (resourceId = entry.shareItemId)"><ItemIcon :id="entry.tooltipItemId" :enhancements="page.tooltips?.[entry.tooltipItemId]" :image="entry.image" :name="entry.name" class="transgressor-icon" /><span class="transgressor-details"><b :style="{ color: entry.rarityColor }">{{ entry.rarityLabel }}</b><br>{{ t('Шанс:') }} <span class="transfer-chance">{{ entry.chance }}%</span><br>{{ t('В наличии:') }} <b class="grnn">{{ entry.count }} {{ t('шт.') }}</b></span></div><b v-if="!page.transgressors.length" class="redd">{{ t('Трансгрессор отсутствует') }}</b></div>
        <GameButton label="Перенести" :disabled="blocked || !source || !target || !resource" @press="confirming = true" />
    </div></GoldFrame></td><td width="10"></td><td width="35%"><SmithList :tooltips="page.tooltips" title="Куда переносим" :items="targets" :selected="targetId" :blocked="blocked" @select="targetId = $event"><template #default="{ entry }"><span :style="{ color: entry.rarityColor }">{{ entry.name }}</span><br><span class="transfer-slot-label">{{ entry.typeLabel }} · {{ entry.slotLabel }}</span></template></SmithList></td>
</tr></tbody></table>
<GameModal v-if="confirming" title="Перенос заточки" @close="confirming = false"><div>{{ t('Перенести заточку') }} +{{ source.level }} {{ t('с') }} «{{ source.name }}» {{ t('на') }} «{{ target.name }}»?</div><p class="redd">{{ t('Шанс успеха:') }} {{ resource.chance }}%. {{ t('При неудаче заточка будет потеряна. Будет израсходован 1 Трансгрессор.') }}</p><GameButton label="Перенести" :disabled="blocked" @press="submit" /> <GameButton label="Отмена" @press="confirming = false" /></GameModal>
</template>
