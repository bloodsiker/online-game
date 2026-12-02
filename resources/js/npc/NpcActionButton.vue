<script setup>
defineProps({
    label: { type: String, required: true },
    href: { type: String, default: '' },
    width: { type: Number, default: 60 },
    type: { type: String, default: 'button' },
    disabled: { type: Boolean, default: false },
});

</script>

<template>
    <b class="butt2" :class="{ pointer: href || !disabled, disabled }"><b>
        <a v-if="href" class="button" :href="href" :style="{ width: `${width}px`, display: 'inline-block', textAlign: 'center' }">{{ label }}</a>
        <input
            v-else
            :value="label"
            :type="type"
            :disabled="disabled"
            :style="{ width: `${width}px` }"
        >
    </b></b>
</template>
