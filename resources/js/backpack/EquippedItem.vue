<script setup>
import { computed } from 'vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { hideTooltip, showTooltip, translate as t } from './request';

const props = defineProps({
    item: Object,
    injury: Object,
    placeholder: String,
    now: Number,
    busy: Boolean,
    enhancements: Object,
});
defineEmits(['remove']);

const remaining = computed(() => Math.max(0, (props.injury?.expires ?? 0) - (props.now ?? Date.now() / 1000)));
const timer = computed(() => {
    const minutes = String(Math.floor(remaining.value / 60)).padStart(2, '0');
    const seconds = String(remaining.value % 60).padStart(2, '0');
    return minutes + ':' + seconds;
});
</script>

<template>
    <span v-if="injury && remaining > 0" class="injury-bandage"
          :class="['injury-bandage--' + injury.severity, { 'injury-bandage--with-image': injury.image }]"
          :aria-label="injury.label" :data-id="injury.id" @mouseenter="showTooltip" @mouseleave="hideTooltip">
        <img v-if="injury.image" :src="injury.image" class="injury-bandage__image" :alt="injury.name">
        <span class="injury-bandage__timer">{{ timer }}</span>
    </span>
    <ItemIcon v-else-if="item" as="div" class="equipped-item item-upgrade-slot" :id="item.id"
              :framed="false" :enhancements="enhancements" :data-upgrade-frame="item.upgradeFrame">
        <template #image>
            <img :src="item.image" :alt="item.name" class="hero-itm equipped-item__image"
                 :class="{ 'equipped-item__image--mirror': !item.removeUrl }">
        </template>
        <button v-if="item.removeUrl" type="button" class="item-put-off" :aria-label="t('снять') + ' ' + item.name"
                :disabled="busy" @click="$emit('remove', item.removeUrl)">{{ t('снять') }}</button>
    </ItemIcon>
    <img v-else :src="placeholder" class="hero-itm" alt="">
</template>
