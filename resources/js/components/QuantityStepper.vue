<script setup>
// − 2 + buttons for choosing a quantity. Use with v-model, or :model-value and
// @update:model-value to act on each change (e.g. update the cart).
const quantity = defineModel({ type: Number, required: true });

defineProps({
    // What the quantity is of, for screen readers: "Quantity of Alpine Jacket".
    label: { type: String, default: 'Quantity' },
    // The lowest it goes. 0 lets − ask to remove the line altogether.
    min: { type: Number, default: 1 },
    max: { type: Number, default: 99 },
    // 'small' for cart rows, 'large' next to a big Add to cart button.
    size: { type: String, default: 'small' },
});
</script>

<template>
    <div class="stepper" :class="size" role="group" :aria-label="label">
        <button
            type="button"
            class="step"
            aria-label="Decrease quantity"
            :disabled="quantity <= min"
            @click="quantity--"
        >
            −
        </button>
        <span class="step-value" aria-live="polite">{{ quantity }}</span>
        <button
            type="button"
            class="step"
            aria-label="Increase quantity"
            :disabled="quantity >= max"
            @click="quantity++"
        >
            +
        </button>
    </div>
</template>

<style scoped>
.stepper {
    display: inline-flex;
    align-items: center;
    border: 1px solid var(--color-border-strong);
    border-radius: var(--radius-control);
}
.step {
    cursor: pointer;
}
.step:hover:not(:disabled) {
    background-color: var(--color-surface-hover);
}
.step:disabled {
    color: var(--color-text-subtle);
    cursor: not-allowed;
}
.step-value {
    font-weight: 600;
    text-align: center;
}

.small .step {
    width: 32px;
    height: 32px;
    font-size: 1.125rem;
}
.small .step-value {
    min-width: 28px;
}

.large {
    height: 48px;
}
.large .step {
    width: 44px;
    height: 100%;
    font-size: 1.25rem;
}
.large .step-value {
    min-width: 32px;
}
</style>
