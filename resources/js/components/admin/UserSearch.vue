<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import adminUserRoutes from '@/routes/admin/users';

const props = defineProps({
    // The current ?search= value.
    search: { type: String, default: '' },
});

const query = ref(props.search);

function runSearch() {
    router.get(
        adminUserRoutes.index.url(),
        query.value ? { search: query.value } : {},
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <form class="search" role="search" @submit.prevent="runSearch">
        <input
            v-model="query"
            class="field search-input"
            type="search"
            placeholder="Search name or email…"
            aria-label="Search users"
        />
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</template>

<style scoped>
.search {
    display: flex;
    gap: 8px;
}
.search-input {
    width: 260px;
    padding: 0 12px;
    background-color: var(--color-surface);
}
</style>
