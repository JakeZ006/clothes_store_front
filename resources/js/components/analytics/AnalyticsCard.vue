<script setup>
// Frame shared by every widget on the analytics page: heading, optional summary, then the body.
defineProps({
    title: {
        type: String,
        required: true,
    },
    // Short line under the title, e.g. "42 products across 7 manufacturers".
    description: {
        type: String,
        default: '',
    },
    // Show the #empty slot instead of the body.
    empty: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <section class="analytics-card">
        <header class="card-header">
            <h2 class="card-title">{{ title }}</h2>
            <p v-if="description" class="card-description">{{ description }}</p>
        </header>

        <div v-if="empty" class="card-empty">
            <slot name="empty">No data yet.</slot>
        </div>
        <slot v-else />
    </section>
</template>

<style scoped>
.analytics-card {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 20px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
}
.card-title {
    font-size: 1.125rem;
    font-weight: 600;
}
.card-description {
    margin-top: 2px;
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
.card-empty {
    padding: 32px 0;
    text-align: center;
    color: var(--color-text-muted);
}
</style>
