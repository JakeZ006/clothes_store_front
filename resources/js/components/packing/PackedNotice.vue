<script setup>
import { grams } from '@/lib/packing';

// Shown after an order is packed: what it went in, and its shipping label to print. The label
// opens in a new tab, in the browser's PDF viewer, to print from there.
defineProps({
    // { id, packaging, weight, label_url }, flashed by PackingController::pack().
    packed: { type: Object, required: true },
});
</script>

<template>
    <section class="panel packed" aria-live="polite">
        <div>
            <p class="eyebrow">Packed</p>
            <p class="summary">
                Order {{ packed.id }} in {{ packed.packaging }} ·
                {{ grams(packed.weight) }}
            </p>
        </div>
        <a
            :href="packed.label_url"
            target="_blank"
            rel="noopener"
            class="btn btn-accent"
            >Print label</a
        >
    </section>
</template>

<style scoped>
.packed {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border-color: var(--color-accent);
    background-color: var(--color-accent-soft);
}
.summary {
    font-size: 1.125rem;
    font-weight: 700;
}
</style>
