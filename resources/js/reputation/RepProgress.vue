<script setup>
import { t } from '../shop/display.js';
defineProps({ percent: Number, hint: String, label: String });
</script>

<template>
    <div class="rep-progress-bar" role="progressbar" :aria-label="label || t('Прогресс репутации')" :aria-valuenow="percent" :title="hint">
        <div class="rep-progress-bar__bg"><div class="rep-progress-bar__fill" :style="{ width: percent + '%' }"></div></div>
        <div class="rep-progress-bar__border" aria-hidden="true">
            <div class="rep-progress-bar__border-left"></div>
            <div class="rep-progress-bar__border-right"></div>
            <div class="rep-progress-bar__border-center"></div>
        </div>
        <div class="rep-progress-bar__text" aria-hidden="true">{{ percent }}%</div>
    </div>
</template>
