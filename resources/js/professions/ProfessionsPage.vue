<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import GameFrame from '../shared/GameFrame.vue';
import ItemIcon from '../shared/ItemIcon.vue';
import { itemTooltip, money, t } from '../shop/display.js';
import './professions.css';

const { initialPage: page } = defineProps({ initialPage: { type: Object, required: true } });
window.itemTooltip = page.tooltips;
const active = ref(page.activeProfessionId);
const profession = computed(() => page.professions.find((entry) => entry.id === active.value));
const info = (id) => `${page.itemInfoBase}/${id}`;
const image = (src) => src ? new URL(src, window.location.origin + '/').href : '/img/bg/empty_slot.gif';
function select(id) {
    window.hideItemTooltip?.();
    active.value = id;
    const url = new URL(window.location.href);
    url.searchParams.set('profession', id);
    if (url.href !== window.location.href) window.history.pushState(null, '', url);
}
function restore() {
    const id = Number(new URLSearchParams(window.location.search).get('profession'));
    active.value = page.professions.some((entry) => entry.id === id) ? id : page.professions[0]?.id;
    window.hideItemTooltip?.();
}
onMounted(() => window.addEventListener('popstate', restore));
onBeforeUnmount(() => window.removeEventListener('popstate', restore));
</script>

<template>
    <GameFrame>
        <main class="professions-wrap">
            <div v-if="!profession" class="empty-page">{{ t('Мирные профессии ещё не настроены.') }}</div>
            <template v-else>
                <nav class="profession-tabs" :aria-label="t('Мирные профессии')">
                    <button v-for="entry in page.professions" :key="entry.id" type="button" class="profession-tab"
                            :class="{ active: entry.id === active }" :aria-pressed="entry.id === active" @click="select(entry.id)">
                        <span class="profession-tab-name">{{ entry.name }}</span>
                        <span class="profession-tab-caption">{{ t(entry.isGathering ? 'добыто ресурсов' : 'изученные рецепты') }}</span>
                        <span class="profession-count">{{ entry.isGathering ? entry.totalGathered : entry.recipesCount }}</span>
                    </button>
                </nav>
                <section :key="profession.id" class="profession-panel active">
                    <header class="profession-summary">
                        <div class="profession-level"><b>{{ profession.level }}</b><span>{{ t('уровень') }}</span></div>
                        <div class="profession-info">
                            <div class="profession-name">{{ profession.name }}</div>
                            <div class="profession-description">{{ profession.description || t('Мирная профессия.') }}</div>
                            <div class="profession-progress-head"><span>{{ t('Прогресс текущего уровня') }}</span><b>{{ profession.experiencePercent }}%</b></div>
                            <div class="profession-progress" role="progressbar" :aria-label="t('Прогресс текущего уровня')"
                                 :aria-valuenow="profession.experiencePercent" :title="`${profession.levelExperience} / ${profession.levelExperienceRequired}`">
                                <div class="profession-progress-fill" :style="{ width: profession.experiencePercent + '%' }"></div>
                            </div>
                        </div>
                    </header>
                    <template v-if="profession.isGathering">
                        <div class="recipes-heading">{{ t('Добыто ресурсов') }} <span class="profession-count">{{ money(profession.totalGathered) }}</span></div>
                        <div v-if="!profession.gatheredResources.length" class="empty-recipes">{{ t('Этим персонажем ещё не добыто ни одного ресурса.') }}</div>
                        <div v-else class="gathering-grid">
                            <article v-for="resource in profession.gatheredResources" :key="resource.shareItemId" class="gathering-card">
                                <ItemIcon class="gathering-icon" :id="resource.shareItemId" :image="image(resource.image)" :name="resource.name" :href="info(resource.shareItemId)" :framed="false" />
                                <div class="gathering-card-body">
                                    <a class="gathering-card-name" :href="info(resource.shareItemId)" target="_blank" rel="noopener" :data-id="resource.shareItemId"
                                       @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ resource.name }}</a>
                                    <div class="gathering-card-count">{{ t('добыто:') }} <b>{{ money(resource.totalGathered) }}</b></div>
                                </div>
                            </article>
                        </div>
                    </template>
                    <template v-else>
                        <div class="recipes-heading">{{ t('Изученные рецепты') }} <span class="profession-count">{{ profession.recipesCount }}</span></div>
                        <div v-if="!profession.recipes.length" class="empty-recipes">{{ t('У этой профессии пока нет изученных рецептов.') }}</div>
                        <div v-else class="recipes-grid">
                            <article v-for="recipe in profession.recipes" :key="recipe.id ?? recipe.shareItemId" class="recipe-card">
                                <ItemIcon class="recipe-icon" :id="recipe.shareItemId" :image="image(recipe.image)" :name="recipe.name" :href="info(recipe.shareItemId)" :framed="false" />
                                <div class="recipe-body">
                                    <a class="recipe-name" :href="info(recipe.shareItemId)" target="_blank" rel="noopener" :data-id="recipe.shareItemId"
                                       @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ recipe.name }}</a>
                                    <div v-if="recipe.description" class="recipe-description">{{ recipe.description }}</div>
                                    <div class="recipe-meta">
                                        <span>{{ t('Требуется:') }} <b>{{ recipe.requiredLevel }} {{ t('ур.') }}</b></span>
                                        <span>{{ t('Опыт:') }} <b>+{{ recipe.experience }}</b></span>
                                        <span v-if="recipe.learnedAt">{{ t('Изучен:') }} <b>{{ recipe.learnedAt }}</b></span>
                                    </div>
                                    <div class="recipe-result">
                                        <ItemIcon :id="recipe.resultShareItemId" :image="image(recipe.resultImage)" :name="recipe.resultName" :href="info(recipe.resultShareItemId)" :framed="false" />
                                        <a :href="info(recipe.resultShareItemId)" target="_blank" rel="noopener" :data-id="recipe.resultShareItemId"
                                           @mouseenter="itemTooltip($event, true)" @mouseleave="itemTooltip($event, false)">{{ recipe.resultName }}</a>
                                        <b>×{{ recipe.resultCount ?? 1 }}</b>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </template>
                </section>
            </template>
        </main>
    </GameFrame>
</template>
