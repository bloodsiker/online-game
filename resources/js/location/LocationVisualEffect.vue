<script setup>
import { defineAsyncComponent } from 'vue';

defineProps({
    effect: { type: Object, required: true },
    image: { type: String, default: null },
    name: { type: String, required: true },
    href: { type: String, default: null },
    preview: Boolean,
});

const HolidayTree = defineAsyncComponent(() => import('./HolidayTree.vue'));
const BottomlessWellEntrance = defineAsyncComponent(() => import('./BottomlessWellEntrance.vue'));
const CityFountain = defineAsyncComponent(() => import('./CityFountain.vue'));
const MistyGate = defineAsyncComponent(() => import('./MistyGate.vue'));
const imageEffects = {
    bottomless_well: BottomlessWellEntrance,
    city_fountain: CityFountain,
    misty_gate: MistyGate,
    southern_gate: MistyGate,
};
</script>

<template>
    <HolidayTree v-if="effect.preset === 'holiday_tree'" :href="href" :position="effect.position" :size="effect.size"
                 :embedded="preview || effect.placement === 'image'" :preview="preview" />
    <div v-else-if="image && imageEffects[effect.preset]"
         :class="{ 'effect-as-background': !preview && effect.placement === 'background' }">
        <component :is="imageEffects[effect.preset]" :image="image" :name="name" :effect="effect" />
    </div>
</template>

<style scoped>
.effect-as-background {
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    display: grid;
    place-items: center;
    overflow: hidden;
    background: #150f18;
}
.effect-as-background > * { width: min(100vw, 100dvh); }
</style>
