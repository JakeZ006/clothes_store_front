<script setup>
import PickProgress from '@/components/picking/PickProgress.vue';
import { shortReference } from '@/lib/picking';

// Every pigeonhole with how full it is. Complete ones (every unit of their order in) are
// highlighted, ready to pack; the one the last garment went into is outlined. One still waiting on
// an out-of-stock garment gets a yellow border; on two or more (or all of it), a red one.
defineProps({
    pigeonholes: { type: Array, required: true },
    // Code of the pigeonhole from the last scan, if any.
    latest: { type: String, default: null },
});

// e.g. "Out of stock: Alpine Jacket (navy, L)", or "2 garments out of stock" when there are more
// (all of them are in the tooltip).
function stockMessage(hole) {
    const missing = hole.out_of_stock;

    if (missing.length === hole.units_total) {
        return 'Every garment is out of stock';
    }

    return missing.length === 1
        ? `Out of stock: ${missing[0]}`
        : `${missing.length} garments out of stock`;
}
</script>

<template>
    <p v-if="!pigeonholes.length" class="muted">No pigeonholes set up.</p>
    <ul v-else class="grid">
        <li
            v-for="hole in pigeonholes"
            :key="hole.id"
            class="hole"
            :class="{
                free: !hole.order_reference,
                complete: hole.complete,
                latest: hole.code === latest,
                'stock-warning': hole.stock_alert === 'warning',
                'stock-danger': hole.stock_alert === 'danger',
            }"
        >
            <p class="code">{{ hole.code }}</p>
            <template v-if="hole.order_reference">
                <p class="order muted" :title="hole.order_reference">
                    {{ shortReference(hole.order_reference) }}
                </p>
                <PickProgress
                    :picked="hole.units_in"
                    :total="hole.units_total"
                    :label="`${hole.code}: ${hole.units_in} of ${hole.units_total} in`"
                    size="compact"
                    class="fill"
                />
                <p v-if="hole.complete" class="ready">Ready to pack</p>
                <!-- Garments it's still waiting for that can't be picked: it may never fill. -->
                <p
                    v-if="hole.stock_alert"
                    class="stock-message"
                    :title="hole.out_of_stock.join(', ')"
                    role="status"
                >
                    {{ stockMessage(hole) }}
                </p>
            </template>
            <p v-else class="muted">Free</p>
        </li>
    </ul>
</template>

<style scoped>
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
}
.hole {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 14px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
}
.hole.free {
    background-color: var(--color-surface-muted);
}
.hole.free .code {
    color: var(--color-text-muted);
}
.hole.complete {
    border-color: var(--color-accent);
    background-color: var(--color-accent-soft);
}
.hole.latest {
    outline: 3px solid var(--color-accent);
    outline-offset: 2px;
}
.code {
    font-size: 1.375rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.order {
    font-size: 0.875rem;
}
/* The compact bar is sized for a table cell: let it fill the card instead. */
.fill :deep(progress) {
    flex: 1;
    width: auto;
    min-width: 0;
}
.ready {
    color: var(--color-accent);
    font-size: 0.875rem;
    font-weight: 700;
}
/* Waiting on garments that can't be picked: thicker border so it stands out across the grid. */
.hole.stock-warning {
    border: 2px solid var(--color-warning-border);
}
.hole.stock-danger {
    border: 2px solid var(--color-danger);
}
.stock-message {
    font-size: 0.8125rem;
    font-weight: 700;
    line-height: 1.3;
}
.stock-warning .stock-message {
    color: var(--color-warning);
}
.stock-danger .stock-message {
    color: var(--color-danger);
}
</style>
