<script setup>
import { router } from '@inertiajs/vue3';
import adminUserRoutes from '@/routes/admin/users';

defineProps({
    users: { type: Array, required: true },
    roles: { type: Array, required: true },
    // The signed-in admin, whose own role can't be changed here.
    me: { type: Object, required: true },
});

function setRole(user, role) {
    if (role === user.role) {
        return;
    }

    router.patch(
        adminUserRoutes.role.url(user.id),
        { role },
        { preserveScroll: true, preserveState: true },
    );
}

const joined = (date) =>
    new Date(date).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
</script>

<template>
    <div class="data-table-wrap">
        <table class="data-table users-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th class="num">Orders</th>
                    <th>Joined</th>
                    <th>Role</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="user in users" :key="user.id">
                    <td class="name">
                        {{ user.name }}
                        <span v-if="user.id === me.id" class="you">(you)</span>
                    </td>
                    <td class="muted">{{ user.email }}</td>
                    <td class="num">{{ user.orders_count }}</td>
                    <td class="muted">{{ joined(user.created_at) }}</td>
                    <td>
                        <select
                            class="field role-select"
                            :value="user.role"
                            :disabled="user.id === me.id"
                            :title="
                                user.id === me.id
                                    ? 'You can’t change your own role'
                                    : undefined
                            "
                            :aria-label="`Role for ${user.name}`"
                            @change="setRole(user, $event.target.value)"
                        >
                            <option
                                v-for="role in roles"
                                :key="role"
                                :value="role"
                            >
                                {{ role }}
                            </option>
                        </select>
                    </td>
                </tr>
                <tr v-if="!users.length">
                    <td colspan="5" class="empty">No accounts found.</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
/* Boxed look: shaded, upper-case header row. */
.users-table th {
    padding: 10px 14px;
    border-bottom-color: var(--color-border);
    background-color: var(--color-surface-muted);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-align: left;
    text-transform: uppercase;
    color: var(--color-text-muted);
}
.users-table td {
    padding: 10px 14px;
    vertical-align: middle;
}
.num {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.name {
    font-weight: 600;
}
.you {
    font-weight: 400;
    color: var(--color-text-subtle);
}
.role-select {
    height: 34px;
    padding: 0 8px;
    background-color: var(--color-surface);
    text-transform: capitalize;
}
.role-select:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.empty {
    padding: 24px;
    text-align: center;
    color: var(--color-text-muted);
}
</style>
