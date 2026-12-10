<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    // Laravel paginator: { current_page, last_page, prev_page_url, next_page_url, ... }
    paginator: { type: Object, required: true },
});
</script>

<template>
    <nav v-if="paginator.last_page > 1" class="pager" aria-label="Pages">
        <Link
            v-if="paginator.prev_page_url"
            :href="paginator.prev_page_url"
            class="btn btn-outline"
            preserve-scroll
            >Previous</Link
        >
        <span class="muted"
            >Page {{ paginator.current_page }} of
            {{ paginator.last_page }}</span
        >
        <Link
            v-if="paginator.next_page_url"
            :href="paginator.next_page_url"
            class="btn btn-outline"
            preserve-scroll
            >Next</Link
        >
    </nav>
</template>

<style scoped>
.pager {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    margin-top: 20px;
}
</style>
