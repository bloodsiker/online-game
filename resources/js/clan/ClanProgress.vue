<script setup>
defineProps({ percent: { type: Number, required: true }, label: { type: String, required: true }, text: String });
</script>

<template>
    <div class="rep-progress-bar" role="progressbar" :aria-label="label" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100" :title="text">
        <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: percent + '%' }"></div></div>
        <div class="rep-progress-bar__border" aria-hidden="true">
            <div class="rep-progress-bar__border-left"></div>
            <div class="rep-progress-bar__border-right"></div>
            <div class="rep-progress-bar__border-center"></div>
        </div>
        <div class="rep-progress-bar__text">{{ text || percent + '%' }}</div>
    </div>
</template>
