<script setup>
import MapCellShareMenu from './MapCellShareMenu.vue';
// Клетка карты. Id u{id}/l{id}/z{id} — как на публичной карте (maps/partials/grid): по ним считают координаты.
const props = defineProps({
    cell: { type: Object, required: true },
    marker: { type: Boolean, default: false },
    arriving: { type: Boolean, default: false },
    marked: { type: Boolean, default: false },
    counter: { type: Object, default: null },
    shareUrl: { type: String, default: null },
    shareLabel: String,
});
defineEmits(['share']);

const ARROWS = { north: '↑', south: '↓', west: '←', east: '→' };
const levelImage = (direction) => `/img/icon/${direction}.gif`;
const counterClass = () => (props.counter ? ['live-on', { 'live-one': props.counter.count === 1 }, props.counter.group !== 'other' ? `live-${props.counter.group}` : null] : null);
</script>

<template>
    <MapCellShareMenu :class="`a${cell.area}`" :url="shareUrl" :label="shareLabel" @share="$emit('share', $event)">
        <div :id="`u${cell.id}`" :class="{ ulocation: marker, 'live-self-arriving': arriving }">
            <div :id="`l${cell.id}`" :class="['s2box', cell.borders, cell.class, { an: marked }]"
                 :style="marked ? { outline: '4px dotted OrangeRed' } : null">
                <s :id="`z${cell.id}`" :class="counterClass()" :title="counter?.title">{{ counter ? counter.count : 0 }}</s>
                <template v-if="cell.level?.before"><a class="alvl" :href="cell.level.href"><img :src="levelImage(cell.level.direction)"
                    hspace="0" vspace="2" border="0" :alt="cell.level.direction" width="26" height="7"></a><br></template>
                <template v-if="cell.label !== null"><em>{{ cell.id }}</em><cite>{{ cell.label }}</cite></template>
                <template v-else>{{ cell.id }}</template>
                <template v-if="cell.level && !cell.level.before"><br><a class="alvl" :href="cell.level.href"><img
                    :src="levelImage(cell.level.direction)" hspace="0" vspace="2" border="0" :alt="cell.level.direction" width="26" height="7"></a></template>
                <a v-if="cell.exit" :href="cell.exit.href" :class="`a${cell.exit.direction}`">{{ ARROWS[cell.exit.direction] }}</a>
                <a v-for="(target, side) in cell.neighbours" :key="side" :href="`#${target}`" :class="`a${side}`">{{ ARROWS[side] }}</a>
            </div>
        </div>
    </MapCellShareMenu>
</template>
