<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { hideTooltip } from './request';

const props = defineProps({
    items: { type: Array, required: true },
    busy: Boolean,
});
const emit = defineEmits(['select', 'sort']);
const list = ref(null);
let sortable;

onMounted(() => {
    sortable = window.Sortable?.create(list.value, {
        animation: 150,
        ghostClass: 'sortable-ghost',
        dataIdAttr: 'data-backpack-id',
        disabled: props.busy,
        onStart: hideTooltip,
        onEnd(event) {
            if (event.oldIndex === event.newIndex) return;
            const ids = sortable.toArray();
            // Restore the previous DOM order before Vue reconciles its keyed children.
            sortable.sort(props.items.map(item => String(item.backpackId)));
            emit('sort', ids);
        },
    });
});
watch(() => props.busy, busy => sortable?.option('disabled', busy));
onUnmounted(() => sortable?.destroy());
</script>

<template>
    <ul ref="list" class="lscroll backpack_list connected-sortable">
        <li v-for="item in items" :key="item.backpackId" class="item item-upgrade-frame" :data-backpack-id="item.backpackId"
            :data-upgrade-frame="item.upgradeFrame">
            <ItemIcon as="button" type="button" class="backpack-item" :id="item.id" :framed="false" :enhancements="item" :aria-label="item.name" :disabled="busy"
                    @click.stop="$emit('select', item, $event)" @contextmenu.prevent.stop="$emit('select', item, $event)">
                <template #image><img :src="item.image" alt="" draggable="false"></template>
                <span v-if="item.count > 1" class="bpdig">{{ item.count }}</span>
            </ItemIcon>
        </li>
    </ul>
</template>
