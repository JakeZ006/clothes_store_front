<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { analytics } from '@/routes';

// Page title, the period in words, and the period presets as one segmented control.
const props = defineProps({
    // { key, label, start, bucket, options: [{ key, label }] } from AnalyticsController.
    period: { type: Object, required: true },
});

const since = computed(() =>
    props.period.start
        ? new Date(props.period.start).toLocaleDateString('en-GB', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : null,
);
</script>

<template>
    <!-- One filter row above everything it scopes. -->
    <div class="page-head">
        <div>
            <h1 class="page-title title">Analytics</h1>
            <p class="muted">
                {{ period.label
                }}<template v-if="since">, since {{ since }}</template>
            </p>
        </div>

        <nav class="period-picker" aria-label="Period">
            <Link
                v-for="option in period.options"
                :key="option.key"
                :href="analytics.url({ query: { period: option.key } })"
                class="period-option"
                :class="{ selected: option.key === period.key }"
                :aria-current="option.key === period.key ? 'true' : undefined"
                preserve-state
                preserve-scroll
            >
                {{ option.label.replace('Last ', '') }}
            </Link>
        </nav>
    </div>
</template>

<style scoped>
.page-head {
    margin-bottom: 8px;
}
/* Smaller than the global .page-title. */
.title {
    font-size: 1.5rem;
    font-weight: 600;
}

.period-picker {
    display: flex;
    flex-wrap: wrap;
    padding: 3px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-control);
    background-color: var(--color-surface-muted);
}
.period-option {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-secondary);
    white-space: nowrap;
}
.period-option:hover {
    color: var(--color-text);
}
.period-option.selected {
    background-color: var(--color-surface);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.08);
    color: var(--color-text);
}
</style>
