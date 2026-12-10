<script setup>
import { shelfCode } from '@/lib/picking';

// Every unit on the list in walking order, with Pick / Undo while the list is open.
defineProps({
    units: { type: Array, required: true },
    // The unit the picker is on now, highlighted.
    current: { type: Object, default: null },
    // Finished or cancelled: no more picking or undoing.
    isComplete: { type: Boolean, required: true },
    // A pick or undo is being sent: don't let a button be pressed twice.
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['pick', 'unpick']);
</script>

<template>
    <ol class="stops">
        <li
            v-for="unit in units"
            :key="unit.id"
            class="stop"
            :class="{
                picked: unit.status !== 'waiting',
                current: !isComplete && unit === current,
            }"
        >
            <span class="stop-number">{{ unit.number }}</span>
            <div class="stop-body">
                <p class="stop-location">
                    {{ shelfCode(unit.location) }}
                    <span class="unit-id">ID {{ unit.id }}</span>
                </p>
                <p>
                    {{ unit.product_name }}
                    <span class="muted">
                        ({{ unit.colour }}, {{ unit.size }})</span
                    >
                </p>
            </div>

            <template v-if="!isComplete">
                <button
                    v-if="unit.status === 'picked'"
                    type="button"
                    class="btn btn-small btn-ghost"
                    :disabled="busy"
                    @click="emit('unpick', unit)"
                >
                    Undo
                </button>
                <button
                    v-else
                    type="button"
                    class="btn btn-small btn-outline"
                    :disabled="busy"
                    @click="emit('pick', unit)"
                >
                    Pick
                </button>
            </template>
            <span
                v-if="unit.status !== 'waiting'"
                class="tick"
                aria-label="Picked"
                >✓</span
            >
        </li>
    </ol>
</template>

<style scoped>
.stops {
    display: flex;
    flex-direction: column;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    overflow: hidden;
}
.stop {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--color-border);
}
.stop:last-child {
    border-bottom: none;
}
.stop.current {
    background-color: var(--color-accent-soft);
}
.stop.picked .stop-body {
    opacity: 0.55;
}
.stop-number {
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border-radius: var(--radius-pill);
    background-color: var(--color-surface-hover);
    font-size: 0.8125rem;
    font-weight: 700;
    line-height: 28px;
    text-align: center;
}
.stop-body {
    flex: 1;
    min-width: 0;
}
.stop-location {
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
/* The unit's ID, which consolidation scans: on the floor it's on the garment's barcode label. */
.unit-id {
    margin-left: 8px;
    color: var(--color-text-muted);
    font-size: 0.8125rem;
    font-weight: 600;
}
.tick {
    color: var(--color-success);
    font-size: 1.25rem;
    font-weight: 700;
}
</style>
