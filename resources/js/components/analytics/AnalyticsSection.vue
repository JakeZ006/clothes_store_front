<script setup>
// Frame for one section of the analytics page: heading and note, then its widgets once its deferred
// props have arrived, or a skeleton until then.
defineProps({
    // Used for the heading id, e.g. "sales" -> "sales-heading".
    id: { type: String, required: true },
    title: { type: String, required: true },
    // A request for this section's props is in flight.
    loading: { type: Boolean, default: false },
    // Every prop the section needs has a value (fresh or cached).
    ready: { type: Boolean, default: false },
});
</script>

<template>
    <section
        class="section"
        :aria-labelledby="`${id}-heading`"
        :aria-busy="loading"
        :class="{ stale: loading && ready }"
    >
        <header class="section-head">
            <h2 :id="`${id}-heading`" class="section-title title">
                {{ title }}
            </h2>
            <p class="section-note"><slot name="note" /></p>
        </header>

        <slot v-if="ready" />

        <div
            v-else
            class="skeleton-section"
            :aria-label="`Loading ${title.toLowerCase()}`"
        >
            <div class="skeleton tiles-skeleton"></div>
            <div class="skeleton chart-skeleton"></div>
        </div>
    </section>
</template>

<style scoped>
.section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 32px;
    transition: opacity 0.2s;
}
/* Reloading after a period change: keep the old figures, faded, so nothing jumps. */
.section.stale {
    opacity: 0.5;
}
.section-head {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--color-border);
}
/* Larger than the global .section-title, and spaced by the header's gap instead. */
.title {
    margin-bottom: 0;
    font-size: 1.25rem;
}
.section-note {
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
/* The sections put their smaller widgets in a .widget-grid. */
:slotted(.widget-grid) {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
    gap: 16px;
    align-items: start;
}

.skeleton-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.skeleton {
    border-radius: var(--radius-card);
    background-color: var(--color-surface-hover);
    animation: pulse 1.2s ease-in-out infinite;
}
.tiles-skeleton {
    height: 104px;
}
.chart-skeleton {
    height: 300px;
}
@keyframes pulse {
    50% {
        opacity: 0.5;
    }
}
@media (prefers-reduced-motion: reduce) {
    .skeleton {
        animation: none;
    }
}
</style>
