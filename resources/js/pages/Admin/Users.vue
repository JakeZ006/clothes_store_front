<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PaginationNav from '@/components/admin/PaginationNav.vue';
import UserSearch from '@/components/admin/UserSearch.vue';
import UsersTable from '@/components/admin/UsersTable.vue';
import AppHeader from '@/components/AppHeader.vue';

defineProps({
    // Laravel paginator: { data, current_page, last_page, prev_page_url, next_page_url, total, ... }
    users: { type: Object, required: true },
    search: { type: String, default: '' },
    roles: { type: Array, required: true },
});

const page = usePage();
const me = computed(() => page.props.auth.user);
const roleError = computed(() => page.props.errors?.role);
</script>

<template>
    <Head title="Users" />
    <AppHeader />

    <main class="page">
        <div class="page-head toolbar">
            <div>
                <h1 class="page-title">Users</h1>
                <p class="page-subtitle">
                    {{ users.total }}
                    {{ users.total === 1 ? 'account' : 'accounts' }}. Pickers
                    can use picking, and admins every admin page, from an
                    allowed IP.
                </p>
            </div>

            <UserSearch :search />
        </div>

        <p v-if="roleError" class="form-error role-error" role="alert">
            {{ roleError }}
        </p>

        <UsersTable :users="users.data" :roles :me />

        <PaginationNav :paginator="users" />
    </main>
</template>

<style scoped>
.toolbar {
    margin-bottom: 20px;
}
.role-error {
    margin-bottom: 12px;
}
</style>
