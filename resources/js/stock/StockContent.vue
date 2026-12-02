<script setup>
import { computed } from 'vue';
import GameFrame from '../shared/GameFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { t } from '../shop/display.js';
import './progress.css';

const props = defineProps({ stock: Object });
const tiers = computed(() => props.stock?.tiers ?? []);
const maximum = computed(() => tiers.value.at(-1)?.threshold ?? 0);
const percent = computed(() => maximum.value > 0 ? Math.max(0, Math.min(100, 100 * props.stock.total / maximum.value)) : 0);
const nextIndex = computed(() => tiers.value.findIndex((tier) => !tier.reached));
const number = new Intl.NumberFormat(document.documentElement.lang, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
</script>

<template>
    <section class="stock-vue">
        <GameFrame :title="stock?.name || t('Акции')">
            <div v-if="stock" class="stock-content">
                <div class="stock-summary">
                    <b class="grnn">{{ t('Акция действует с') }} {{ stock.startsAt }} {{ t('по') }} {{ stock.endsAt }}</b>
                    <div class="redd"><b>{{ t('Сумма пополнений накапливается, награда выдаётся автоматически') }}</b></div>
                    <div class="grnn">{{ t('После окончания акции накопленная сумма обнуляется.') }}</div>
                </div>

                <template v-if="tiers.length">
                    <div class="bank-premium-progress">
                        <div class="bank-premium-progress__cont">
                            <div class="bank-premium-progress__bar">
                                <div class="b-progress-bar fill_red" role="progressbar" :aria-label="t('Прогресс акции')" :aria-valuenow="Math.round(percent)">
                                    <div class="b-progress-bar__bg"><div class="b-progress-bar__bg-bright" :style="{ width: percent + '%' }"></div></div>
                                    <div class="b-progress-bar__border" aria-hidden="true">
                                        <div class="b-progress-bar__border-l"></div><div class="b-progress-bar__border-r"></div><div class="b-progress-bar__border-c"></div>
                                    </div>
                                    <div class="b-progress-bar__text bank-info-money">{{ number.format(stock.total) }} / {{ number.format(maximum) }}</div>
                                </div>
                            </div>
                            <div class="stock-markers" aria-hidden="true">
                                <div v-for="(tier, index) in tiers" :key="tier.id" class="stock-marker"
                                     :style="{ left: (maximum > 0 ? tier.threshold / maximum * 100 : (index + 1) / tiers.length * 100) + '%' }">
                                    <span :class="{ reached: tier.reached }">{{ index + 1 }}</span>
                                    <small><img src="/img/icon/m_dmd.gif" alt=""> {{ number.format(tier.threshold) }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-if="nextIndex >= 0" class="stock-summary">
                        {{ t('Пополните ещё на') }} <b><img src="/img/icon/m_dmd.gif" alt=""> {{ number.format(tiers[nextIndex].threshold - stock.total) }}</b>
                        {{ t('и получите бонус') }} №{{ nextIndex + 1 }}.
                    </p>
                    <p v-else class="stock-summary grnn"><b>{{ t('Вы достигли максимального уровня акции!') }}</b></p>
                    <table class="stock-rewards coll w100">
                        <thead><tr><th scope="col">#</th><th scope="col">{{ t('Сумма пополнения') }}</th><th scope="col">{{ t('Награда') }}</th></tr></thead>
                        <tbody>
                            <tr v-for="(tier, index) in tiers" :key="tier.id" :class="{ reached: tier.reached }">
                                <td><b class="redd">{{ index + 1 }}</b></td>
                                <td class="stock-threshold"><img src="/img/icon/m_dmd.gif" :alt="t('Бриллианты')"> {{ number.format(tier.threshold) }}</td>
                                <td>
                                    <div v-for="item in tier.items" :key="item.id" class="stock-item">
                                        <ItemIcon :id="item.itemId" :name="item.name" :image="item.image" :href="item.url" :framed="false" />
                                        <span v-if="item.count > 0" class="stock-count">{{ item.count }}</span>
                                    </div>
                                    <span v-if="!tier.items.length">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </template>
            </div>
            <p v-else class="stock-empty">{{ t('Акция сейчас не проводится') }}</p>
        </GameFrame>
    </section>
</template>

<style>
.stock-vue { font:12px Tahoma, sans-serif; }
.stock-content { padding:6px 4px; }
.stock-summary, .stock-empty { text-align:center; }
.stock-empty { padding:30px; color:#888; }
.stock-vue .bank-premium-progress { padding-inline:30px; }
.stock-vue .b-progress-bar__text { font-weight:bold; }
.stock-markers { position:absolute; inset:0 5px auto; pointer-events:none; }
.stock-marker { position:absolute; top:4px; transform:translateX(-50%); text-align:center; white-space:nowrap; }
.stock-marker span { display:inline-grid; place-items:center; min-width:24px; height:24px; border-radius:50%; background:#924746; color:white; font-weight:bold; }
.stock-marker .reached { background:#32642b; }
.stock-marker small { display:block; margin-top:7px; }
.stock-summary img, .stock-threshold img, .stock-marker img { width:11px; height:11px; vertical-align:middle; }
.stock-rewards { background:#ffedbcc4; }
.stock-rewards th, .stock-rewards td { border:1px solid #db9f73; padding:6px; }
.stock-rewards th { background:#ff000021; color:#284310; }
.stock-rewards td:first-child { text-align:center; }
.stock-rewards td:last-child { width:100%; }
.stock-rewards .reached { background:#e8f5e980; }
.stock-threshold { white-space:nowrap; text-align:center; }
.stock-item { display:inline-block; position:relative; margin:1px; vertical-align:middle; }
.stock-item a, .stock-item img { display:block; width:59px; height:59px; object-fit:cover; }
.stock-count { position:absolute; bottom:2px; right:2px; min-width:32px; background:#6e534c; color:#f6d9a6; border:1px solid #6f4a24; text-align:center; pointer-events:none; }
</style>
