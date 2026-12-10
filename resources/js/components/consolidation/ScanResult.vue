<script setup>
import { shortReference } from '@/lib/picking';

// Where the last scanned garment goes, in text big enough to read from across the bench:
// its pigeonhole (PH-07) or Send to packing. A refused scan shows its reason in the same place.
defineProps({
    // From App\Services\Consolidation::scan(), or null before the first scan.
    scan: { type: Object, default: null },
    error: { type: String, default: null },
});
</script>

<template>
    <section class="panel panel-raised result" aria-live="polite">
        <template v-if="error">
            <p class="eyebrow danger">Can't scan that</p>
            <p class="error" role="alert">{{ error }}</p>
        </template>

        <template v-else-if="scan">
            <p class="eyebrow">
                Unit {{ scan.unit_id }}
                <span v-if="scan.repeat" class="repeat">· Already scanned</span>
            </p>
            <p
                class="destination"
                :class="{ packing: scan.destination === 'packing' }"
            >
                {{
                    scan.destination === 'packing'
                        ? 'Send to packing'
                        : scan.pigeonhole
                }}
            </p>
            <p class="detail">
                Order
                <span :title="scan.order_reference">{{
                    shortReference(scan.order_reference)
                }}</span>
                ·
                <strong
                    v-if="scan.complete && scan.destination === 'pigeonhole'"
                    >Order complete: ready to pack</strong
                >
                <template v-else-if="scan.destination === 'pigeonhole'"
                    >{{ scan.units_in }} of {{ scan.units_total }} in</template
                >
                <template v-else>Single garment</template>
            </p>
        </template>

        <p v-else class="waiting muted">
            Scan a picked garment to see where it goes.
        </p>
    </section>
</template>

<style scoped>
.result {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-height: 200px;
    justify-content: center;
}
.destination {
    font-size: 4.5rem;
    font-weight: 800;
    line-height: 1;
    letter-spacing: 0.02em;
    font-variant-numeric: tabular-nums;
}
.destination.packing {
    font-size: 3rem;
}
.detail {
    color: var(--color-text-muted);
    font-weight: 600;
}
.detail strong {
    color: var(--color-accent);
}
.repeat {
    color: var(--color-text-muted);
}
.danger {
    color: var(--color-danger);
}
.error {
    color: var(--color-danger);
    font-size: 1.5rem;
    font-weight: 700;
}
.waiting {
    font-size: 1.125rem;
}

@media (max-width: 640px) {
    .destination {
        font-size: 3.5rem;
    }
    .destination.packing {
        font-size: 2.25rem;
    }
}
</style>
