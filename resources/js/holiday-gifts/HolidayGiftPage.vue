<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue';
import InsetFrame from '../festival/InsetFrame.vue';
import HolidayGiftArt from './HolidayGiftArt.vue';

const props = defineProps({ page: { type: Object, required: true } });
const campaigns = ref(props.page.campaigns);
const pending = ref(new Set());
const errors = ref({});
let tooltipCard = null;

async function claim(event, campaign) {
    if (pending.value.has(campaign.id)) return;

    const form = event.currentTarget;
    const body = new FormData(form);
    body.delete('_token');
    pending.value.add(campaign.id);
    delete errors.value[campaign.id];

    try {
        const response = await window.GameActionRequest.request(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body,
            refreshWhenIdle: true,
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || typeof result?.message !== 'string') {
            errors.value[campaign.id] = result?.errors?.gift?.[0] || result?.message || props.page.labels.request_failed;
        } else {
            hideTooltip();
            campaign.received = result.message;
            campaign.receivedGift = result.gift;
        }
    } catch {
        errors.value[campaign.id] = props.page.labels.request_failed;
    } finally {
        pending.value.delete(campaign.id);
        await nextTick();
        document.getElementById(`holiday-result-${campaign.id}`)?.focus();
    }
}

function showTooltip(event) {
    const card = event.currentTarget;
    if (!card.dataset.id) return;
    if (event.type === 'focusin' && tooltipCard === card) return;
    if (typeof showItemInfo !== 'function') return;

    const { right, top } = card.getBoundingClientRect();
    const position = event.type === 'focusin' ? { clientX: right, clientY: top } : event;
    showItemInfo(card, position, 2);
    tooltipCard = card;
}

function dismissCardTooltip(event) {
    const card = event.currentTarget;
    if (tooltipCard !== card || (event.type === 'focusout' && card.matches(':hover'))) return;

    hideTooltip();
}

function hideTooltip() {
    tooltipCard = null;
    window.hideItemTooltip?.();
}

function escapeTooltip(event) {
    if (event.key === 'Escape') hideTooltip();
}

onMounted(() => document.addEventListener('keydown', escapeTooltip));
onUnmounted(() => {
    document.removeEventListener('keydown', escapeTooltip);
    hideTooltip();
});
</script>

<template>
    <p v-if="page.error" class="holiday-message holiday-message--error" role="alert">{{ page.error }}</p>
    <p v-else-if="page.message" class="holiday-message" role="status">{{ page.message }}</p>

    <InsetFrame v-for="campaign in campaigns" :key="campaign.id" class="holiday-inset">
        <section class="holiday-campaign">
            <h2 :id="`holiday-campaign-${campaign.id}`">{{ campaign.name }}</h2>
            <p v-if="campaign.description">{{ campaign.description }}</p>
            <template v-if="campaign.received">
                <p :id="`holiday-result-${campaign.id}`" class="holiday-message" role="status" tabindex="-1">{{ campaign.received }}</p>
                <div v-if="campaign.receivedGift" class="holiday-grid">
                    <article class="holiday-option holiday-option--received" :data-id="campaign.receivedGift.id"
                        :tabindex="campaign.receivedGift.id ? 0 : undefined"
                        @mouseenter="showTooltip" @mouseleave="dismissCardTooltip" @focusin="showTooltip" @focusout="dismissCardTooltip">
                        <HolidayGiftArt :gift="campaign.receivedGift" />
                    </article>
                </div>
            </template>
            <template v-else-if="campaign.options.length">
                <p>{{ campaign.opensAt }}</p>
                <form :action="campaign.claimUrl" method="post" :aria-labelledby="`holiday-campaign-${campaign.id}`" @submit.prevent="claim($event, campaign)">
                    <component :is="campaign.options.length > 1 ? 'fieldset' : 'div'" class="holiday-options">
                        <legend v-if="campaign.options.length > 1">{{ page.labels.choose }}</legend>
                        <div class="holiday-grid">
                            <component :is="campaign.options.length > 1 ? 'label' : 'div'"
                                v-for="gift in campaign.options" :key="gift.id" class="holiday-option" :data-id="gift.id"
                                :for="campaign.options.length > 1 ? `holiday-gift-${campaign.id}-${gift.id}` : undefined"
                                :tabindex="campaign.options.length === 1 ? 0 : undefined"
                                @mouseenter="showTooltip" @mouseleave="dismissCardTooltip" @focusin="showTooltip" @focusout="dismissCardTooltip">
                                <input v-if="campaign.options.length > 1" :id="`holiday-gift-${campaign.id}-${gift.id}`" type="radio" name="gift" :value="gift.id" required>
                                <input v-else type="hidden" name="gift" :value="gift.id">
                                <HolidayGiftArt :gift="gift" />
                            </component>
                        </div>
                    </component>
                    <span class="butt1 pointer"><span><input class="grnn" type="submit" :value="page.labels.claim" :disabled="pending.has(campaign.id)"></span></span>
                </form>
                <p v-if="errors[campaign.id]" :id="`holiday-result-${campaign.id}`" class="holiday-message holiday-message--error" role="alert" tabindex="-1">{{ errors[campaign.id] }}</p>
            </template>
            <p v-else>{{ page.labels.unavailable }}</p>
        </section>
    </InsetFrame>
    <InsetFrame v-if="!campaigns.length" class="holiday-inset">
        <p class="holiday-campaign">{{ page.labels.no_events }}</p>
    </InsetFrame>
</template>
