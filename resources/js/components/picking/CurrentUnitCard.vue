<script setup>
import { shelfCode, shelfWords, shortReference } from '@/lib/picking';

// The one thing for the picker to do now: go to this shelf and take this garment.
// The shelf is in large text, to read at arm's length on a handheld.
defineProps({
    unit: { type: Object, required: true },
    total: { type: Number, required: true },
    // The unit after this one, to show where the picker goes next.
    upNext: { type: Object, default: null },
    // A pick is being sent: don't let the button be pressed twice.
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['pick']);
</script>

<template>
    <section class="panel panel-raised next" aria-labelledby="next-heading">
        <p id="next-heading" class="eyebrow">
            Unit {{ unit.number }} of {{ total }} · ID {{ unit.id }}
        </p>
        <p class="location">{{ shelfCode(unit.location) }}</p>
        <p class="location-words">{{ shelfWords(unit.location) }}</p>

        <div class="product">
            <span
                class="product-swatch"
                :style="{ backgroundColor: unit.colour }"
            ></span>
            <div>
                <p class="product-name">{{ unit.product_name }}</p>
                <p class="muted">
                    {{ unit.manufacturer_name }} ·
                    <span class="capitalize">{{ unit.colour }}</span> · Size
                    {{ unit.size }}
                </p>
                <p class="muted small">
                    Order
                    <span :title="unit.order_reference">{{
                        shortReference(unit.order_reference)
                    }}</span>
                    · {{ unit.customer_name }}
                </p>
            </div>
        </div>

        <button
            type="button"
            class="btn btn-accent btn-block big-button"
            :disabled="busy"
            @click="emit('pick', unit)"
        >
            Picked
        </button>

        <p v-if="upNext" class="muted small">
            Then: {{ shelfCode(upNext.location) }}
        </p>
    </section>
</template>

<style scoped>
.next {
    display: flex;
    flex-direction: column;
    gap: 16px;
    border-color: var(--color-accent);
}
.location {
    font-size: 3.5rem;
    font-weight: 800;
    line-height: 1;
    letter-spacing: 0.02em;
    font-variant-numeric: tabular-nums;
}
.location-words {
    margin-top: -8px;
    color: var(--color-text-muted);
    font-weight: 600;
}
.product {
    display: flex;
    align-items: center;
    gap: 12px;
}
.product-swatch {
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border: 1px solid var(--color-border-swatch);
    border-radius: var(--radius-control);
}
.product-name {
    font-size: 1.125rem;
    font-weight: 700;
}
.small {
    font-size: 0.8125rem;
}
</style>
