<script setup>
// A progress bar with "3 of 10 picked" beside it. 'wide' fills the row on the pick list page;
// 'compact' fits in a table cell.
defineProps({
    picked: { type: Number, required: true },
    total: { type: Number, required: true },
    label: { type: String, default: 'Units picked' },
    size: { type: String, default: 'wide' },
});
</script>

<template>
    <div class="progress" :class="size">
        <progress :value="picked" :max="total" :aria-label="label"></progress>
        <span v-if="size === 'wide'">{{ picked }} of {{ total }} picked</span>
        <span v-else>{{ picked }} / {{ total }}</span>
    </div>
</template>

<style scoped>
.progress {
    display: flex;
    align-items: center;
    white-space: nowrap;
}
.progress progress {
    accent-color: var(--color-accent);
}
.wide {
    gap: 12px;
    font-weight: 600;
}
.wide progress {
    flex: 1;
    height: 10px;
}
.compact {
    gap: 8px;
}
.compact progress {
    width: 100px;
}
</style>
