<script setup>
import { ref } from 'vue';
import ShopAmount from './ShopAmount.vue';
import ShopCost from './ShopCost.vue';
import ShopRequirements from './ShopRequirements.vue';
import { itemTooltip, t } from './display.js';

defineProps({ offer: { type: Object, required: true }, action: String, busy: Boolean });
const emit = defineEmits(['add']);
const quantity = ref(1);
</script>

<template>
    <form class="store-list-item" :class="{ locked: offer.locked }" method="post" :action="action"
          @submit.prevent="!offer.locked && emit('add', offer.shopItemId, quantity)">
        <a class="shop-item-frame" :href="offer.infoUrl" :data-id="offer.itemId" target="_blank" rel="noopener"
           @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">
            <img :src="offer.image" :alt="offer.name">
        </a>
        <div class="shop-product-detail">
            <a class="shop-product-name" :href="offer.infoUrl" :data-id="offer.itemId" :style="{ color: offer.color }"
               target="_blank" rel="noopener" @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ offer.name }}</a>
            <div class="shop-type">
                <img :src="'/img/icon/tbl-shp_item-icon.gif'" width="11" height="10" alt=""> {{ offer.typeName }}
            </div>
            <div v-if="offer.requiredLevel != null" class="shop-type">
                <img :src="'/img/icon/tbl-shp_level-icon.gif'" width="11" height="10" alt=""> {{ t('Уровень') }} <b class="red">{{ offer.requiredLevel }}</b>
            </div>
            <div v-if="offer.availability" class="shop-purchase-limit">
                {{ offer.availability.label }}<template v-if="offer.availability.nextLabel"><br>{{ offer.availability.nextLabel }}</template>
            </div>
            <div v-if="offer.minReputationPoints > 0" class="shop-reputation-need">
                {{ t('Требование:') }} {{ offer.minReputationPoints }} {{ t('реп.') }}
            </div>
            <div class="shop-product-controls">
                <ShopCost :coins="offer.price" :diamonds="offer.diamond" :base-price="offer.basePrice" />
                <ShopAmount v-model="quantity" :max="10000" :disabled="busy || offer.locked" />
                <b class="butt2 pointer"><b><input type="submit" :value="t('В корзину')" :disabled="busy || offer.locked"></b></b>
            </div>
            <ShopRequirements :rows="offer.requirements" :show-owned="true" />
        </div>
    </form>
</template>
