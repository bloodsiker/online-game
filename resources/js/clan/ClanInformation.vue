<script setup>
import { ref, watch } from 'vue';
import { t } from '../shop/display.js';
import { formPayload } from './actions.js';
import ClanPanel from './ClanPanel.vue';
import ClanButton from './ClanButton.vue';

const props = defineProps({ page: { type: Object, required: true }, busy: Boolean });
const emit = defineEmits(['action']);
const labels = ['Новость 1:', 'Новость 2:', 'Новость 3:'];
const description = ref(props.page.description);
const news = ref([...props.page.news]);

watch(() => props.page.description, value => { description.value = value; });
watch(() => props.page.news, (next, previous) => {
    for (const [index, entry] of next.entries()) {
        if (entry !== previous[index]) news.value[index] = entry;
    }
});
</script>

<template>
    <ClanPanel :title="t('Описание клана')">
        <form :action="page.saveDescription" method="post"
              @submit.prevent="page.saveDescription && emit('action', page.saveDescription, formPayload($event))">
            <textarea v-model="description" name="description" rows="15" class="info-textarea dbgl2 brd b small lscroll"
                      :readonly="!page.saveDescription || busy" :aria-label="t('Описание клана')"></textarea>
            <div v-if="page.saveDescription" class="clan-form-save">
                <ClanButton type="submit" :disabled="busy" :label="t('Сохранить изменения')" :width="160" />
            </div>
        </form>
    </ClanPanel>
    <ClanPanel :title="t('Новости')">
        <form :action="page.saveNews" method="post" @submit.prevent="page.saveNews && emit('action', page.saveNews, formPayload($event))">
            <template v-for="(label, index) in labels" :key="label">
                <label :for="'clan-news-' + index">{{ t(label) }}</label><br>
                <textarea v-model="news[index]" :id="'clan-news-' + index" :name="'news_' + (index + 1)" rows="6"
                          class="info-textarea dbgl2 brd b small lscroll" :readonly="!page.saveNews || busy"></textarea>
            </template>
            <div v-if="page.saveNews" class="clan-form-save">
                <ClanButton type="submit" :disabled="busy" :label="t('Сохранить изменения')" :width="160" />
            </div>
        </form>
    </ClanPanel>
</template>
