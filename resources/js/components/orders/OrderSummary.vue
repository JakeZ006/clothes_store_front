<script setup>
// Box with an order's item count and total, e.g. beside the checkout lines or on a receipt.
// Put a button (and its errors) in the default slot to show it above the note; the box is
// then a little roomier, with the note centred under the button.
import { computed, useId, useSlots } from 'vue';

defineProps({
    heading: { type: String, required: true },
    itemsLabel: { type: String, required: true },
    itemsValue: { type: [String, Number], required: true },
    total: { type: [String, Number], required: true },
    note: { type: String, default: '' },
    // The box's element: 'aside' when it sits beside the page's main content.
    as: { type: String, default: 'section' },
});

const headingId = useId();
const slots = useSlots();
const hasAction = computed(() => !!slots.default);
</script>

<template>
    <component
        :is="as"
        class="summary panel panel-muted"
        :class="{ 'has-action': hasAction }"
        :aria-labelledby="headingId"
    >
        <h2 :id="headingId" class="section-title summary-heading">
            {{ heading }}
        </h2>
        <p class="summary-row">
            <span>{{ itemsLabel }}</span>
            <span>{{ itemsValue }}</span>
        </p>
        <p class="summary-row summary-total">
            <span>Total</span>
            <span>£{{ total }}</span>
        </p>
        <slot />
        <p v-if="note" class="summary-note">{{ note }}</p>
    </component>
</template>

<style scoped>
.summary {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.summary-heading {
    margin-bottom: 2px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
}
.summary-total {
    padding-top: 10px;
    border-top: 1px solid var(--color-border);
    font-size: 1.125rem;
    font-weight: 700;
}
.summary-note {
    font-size: 0.8125rem;
    color: var(--color-text-muted);
}

.has-action {
    gap: 12px;
}
.has-action .summary-heading {
    margin-bottom: 0;
}
.has-action .summary-total {
    padding-top: 12px;
}
.has-action .summary-note {
    text-align: center;
}
</style>
