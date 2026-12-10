<script setup>
// Orders ready to pack, oldest paid first, each with where to collect it from. Open looks the
// order up as if its barcode had been scanned.
defineProps({
    orders: { type: Array, required: true },
    // The order on screen now, highlighted.
    current: { type: Number, default: null },
});

const emit = defineEmits(['open']);
</script>

<template>
    <p v-if="!orders.length" class="muted">
        Nothing to pack. Orders appear here once every garment is scanned in at
        consolidation.
    </p>
    <ol v-else class="orders">
        <li
            v-for="order in orders"
            :key="order.id"
            class="order"
            :class="{ current: order.id === current }"
        >
            <span class="order-id">{{ order.id }}</span>
            <div class="order-body">
                <p>{{ order.customer_name }}</p>
                <p class="muted small">
                    {{ order.units }}
                    {{ order.units === 1 ? 'garment' : 'garments' }} ·
                    {{ order.pigeonhole ?? 'Packing bench' }}
                </p>
            </div>
            <button
                type="button"
                class="btn btn-small btn-outline"
                :aria-label="`Open order ${order.id}`"
                @click="emit('open', order.id)"
            >
                Open
            </button>
        </li>
    </ol>
</template>

<style scoped>
.orders {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    overflow: hidden;
}
.order {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--color-border);
}
.order:last-child {
    border-bottom: none;
}
.order.current {
    background-color: var(--color-accent-soft);
}
/* The ID is what gets scanned, so it leads the row. */
.order-id {
    flex-shrink: 0;
    min-width: 48px;
    font-size: 1.125rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.order-body {
    flex: 1;
    min-width: 0;
}
.small {
    font-size: 0.8125rem;
}
</style>
