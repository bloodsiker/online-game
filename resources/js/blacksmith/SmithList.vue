<script setup>
import GoldFrame from '../shared/GoldFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import GameButton from '../shared/GameButton.vue';
import { t } from '../shop/display.js';
defineProps({ title: String, items: Array, tooltips: Object, selected: [Number, String], blocked: Boolean, none: String, empty: String });
const emit = defineEmits(['select']);
</script>
<template><GoldFrame :title="title && t(title)"><table class="smith-list" width="100%" border="0" cellspacing="0" cellpadding="0"><tbody>
    <tr v-if="none" class="scroll-row" @click="!blocked && emit('select', null)"><td colspan="2" align="center" style="padding:4px"><GameButton :label="t(none)" :disabled="blocked" /></td></tr>
    <tr v-for="entry in items" :key="entry.id ?? entry.shareItemId" class="item-row scroll-row gem-row rune-row" :class="{ selected: (entry.id ?? entry.shareItemId) === selected }" @click="!blocked && emit('select', entry.id ?? entry.shareItemId)">
        <td width="44"><ItemIcon :id="entry.tooltipItemId ?? entry.id" :image="entry.image" :name="entry.name"
                                 :enhancements="tooltips?.[entry.tooltipItemId ?? entry.id]" :framed="false" class="smith-list-icon" /></td>
        <td><slot :entry="entry">{{ entry.name }} <span v-if="entry.level || entry.upgradeLevel" class="lvl-badge">+{{ entry.level || entry.upgradeLevel }}</span><span v-if="entry.count > 1" style="color:#888"> ({{ entry.count }})</span><div v-if="entry.rangeLabel" style="font-size:10px;color:#888">{{ entry.rangeLabel }}</div></slot></td>
    </tr>
    <tr v-if="!items?.length"><td colspan="2" class="empty-list">{{ t(empty || 'Нет предметов') }}</td></tr>
</tbody></table></GoldFrame></template>
