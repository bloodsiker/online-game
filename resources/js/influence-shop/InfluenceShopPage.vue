<script setup>
import ItemIcon from '../shared/ItemIcon.vue';
import { useGamePage } from '../shared/useGamePage.js';
import { money, t } from '../shop/display.js';
import './shop.css';

const props = defineProps({ initialPage: { type: Object, required: true } });
const { page, busy, stale, message, failed, notice, mutate, refresh } = useGamePage(props.initialPage, {
    valid: (data) => data?.kind === 'influence-shop',
    fallback: t('Не удалось совершить покупку.'),
    applied(next) {
        window.parent.sendToFrame?.('character-frame', { money: next.money, diamond: next.diamond }, window.location.origin);
    },
});
notice(props.initialPage.message);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function buy(event, url) {
    mutate(url, new FormData(event.currentTarget));
}
</script>

<template>
    <main class="influence-shop" :aria-busy="busy">
        <h1>{{ page.name }}</h1>
        <div v-if="message" class="shop-message" :class="{ redd: failed }" role="status">{{ message }}</div>
        <button v-if="stale && !busy" type="button" @click="refresh">{{ t('Обновить') }}</button>
        <section v-for="section in page.sections" :key="section.id" class="influence-section">
            <div class="influence-section__title">{{ section.name }} <span>{{ t('Ваше влияние:') }} {{ money(section.points) }}</span></div>
            <div class="influence-section__items">
                <article v-for="item in section.items" :key="item.id" class="influence-shop-item" :class="{ 'is-locked': !item.unlocked }">
                    <ItemIcon class="influence-shop-item__image" :id="item.itemId" :image="item.image || '/img/bg/empty_slot.gif'"
                              :name="item.name" :href="item.info" :framed="false" />
                    <div class="influence-shop-item__body">
                        <div :id="'influence-offer-' + item.id" class="influence-shop-item__name">{{ item.name }}</div>
                        <div v-if="item.limit" class="shop-purchase-limit">{{ item.limit }}<template v-if="item.available"><br>{{ item.available }}</template></div>
                        <div>{{ t('Нужно влияния:') }} {{ money(item.required) }}</div>
                        <div>{{ t('Цена:') }} {{ money(item.price) }} {{ t('монет') }}<template v-if="item.diamond"> + {{ item.diamond }} {{ t('алм.') }}</template></div>
                        <form v-if="item.unlocked" method="post" :action="item.buy" :aria-labelledby="'influence-offer-' + item.id"
                              @submit.prevent="buy($event, item.buy)">
                            <input type="hidden" name="_token" :value="csrf">
                            <input type="number" name="quantity" min="1" max="999" value="1" required :aria-label="t('Количество')">
                            <span class="butt1 pointer"><span><button type="submit" class="butt1 shop" :disabled="busy || stale">{{ t('Купить') }}</button></span></span>
                        </form>
                        <b v-else>{{ t('Товар пока недоступен') }}</b>
                    </div>
                </article>
            </div>
        </section>
        <p v-if="!page.sections.length">{{ t('В магазине пока нет разделов влияния.') }}</p>
        <p style="text-align:center"><a :href="page.back">{{ t('Вернуться на локацию') }}</a></p>
    </main>
</template>

<style>
.influence-shop-item__image { display:block; }
.shop-purchase-limit { margin-top:6px; line-height:1.4; color:#75503a; }
</style>
