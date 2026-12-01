<script setup>
defineProps({
    label: { type: String, required: true },
    type: { type: String, default: 'button' },
    small: Boolean,
    disabled: Boolean,
    width: Number,
});
</script>

<template>
    <component :is="small ? 'b' : 'span'" class="pointer" :class="small ? 'butt2' : 'butt1'">
        <component :is="small ? 'b' : 'span'">
            <input :type="type" :value="label" :disabled="disabled" :style="width ? { width: width + 'px' } : null">
        </component>
    </component>
</template>
