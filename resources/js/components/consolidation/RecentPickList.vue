<script setup>
import { shortReference } from '@/lib/picking';

// The operator's most recent pick list: every garment's ID (what a barcode scanner would read),
// whether it's been scanned in yet and where it went. Scan sends a unit's ID as if scanned.
defineProps({
    list: { type: Object, required: true },
    // A scan is in flight: don't let a button be pressed twice.
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['scan']);
</script>

<template>
    <ol class="units">
        <li
            v-for="unit in list.units"
            :key="unit.id"
            class="unit"
            :class="{ done: unit.status !== 'picked' }"
        >
            <span class="unit-id">{{ unit.id }}</span>
            <div class="unit-body">
                <p>
                    {{ unit.product_name }}
                    <span class="muted">
                        ({{ unit.colour }}, {{ unit.size }})</span
                    >
                </p>
                <p class="muted small" :title="unit.order_reference">
                    Order {{ shortReference(unit.order_reference) }}
                </p>
            </div>

            <button
                v-if="unit.status === 'picked'"
                type="button"
                class="btn btn-small btn-outline"
                :disabled="busy"
                :aria-label="`Scan unit ${unit.id}`"
                @click="emit('scan', unit.id)"
            >
                Scan
            </button>
            <span v-else-if="unit.status === 'waiting'" class="state muted"
                >Not picked</span
            >
            <span v-else-if="unit.status === 'packed'" class="state muted"
                >Packed</span
            >
            <span v-else class="state went">
                ✓ {{ unit.pigeonhole ?? 'Packing' }}
            </span>
        </li>
    </ol>
</template>

<style scoped>
.units {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    overflow: hidden;
}
.unit {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--color-border);
}
.unit:last-child {
    border-bottom: none;
}
.unit.done .unit-body,
.unit.done .unit-id {
    opacity: 0.55;
}
/* The ID is what gets scanned, so it leads the row. */
.unit-id {
    flex-shrink: 0;
    min-width: 56px;
    font-size: 1.125rem;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.unit-body {
    flex: 1;
    min-width: 0;
}
.small {
    font-size: 0.8125rem;
}
.state {
    font-size: 0.875rem;
    font-weight: 600;
    white-space: nowrap;
}
.went {
    color: var(--color-success);
}
</style>
