<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BaseModal from '@/components/BaseModal.vue';
import { dateTime } from '@/lib/picking';
import pickingRoutes from '@/routes/picking';

// Recently cancelled pick lists: who had them, when they were cancelled and why. Admins get a
// trash can on each row to delete its record (the route checks the role too).
defineProps({
    lists: { type: Array, required: true },
});

const page = usePage();
const isAdmin = computed(() => page.props.isAdmin);

// The list whose removal is being confirmed, or null.
const removing = ref(null);
const form = useForm({});

function remove() {
    form.delete(pickingRoutes.remove.url(removing.value.id), {
        preserveScroll: true,
        onSuccess: () => (removing.value = null),
    });
}

function close() {
    if (!form.processing) {
        removing.value = null;
        form.clearErrors();
    }
}
</script>

<template>
    <table class="data-table pick-lists">
        <thead>
            <tr>
                <th scope="col">List</th>
                <th scope="col">Picker</th>
                <th scope="col">Started</th>
                <th scope="col">Cancelled</th>
                <th scope="col">Reason</th>
                <th v-if="isAdmin" scope="col">
                    <span class="sr-only">Remove</span>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="list in lists" :key="list.id">
                <td>
                    <Link
                        :href="pickingRoutes.show.url(list.id)"
                        class="accent-link"
                        >#{{ list.id }}</Link
                    >
                </td>
                <td>{{ list.picker_name }}</td>
                <td>{{ dateTime(list.created_at) }}</td>
                <td>{{ dateTime(list.cancelled_at) }}</td>
                <td>{{ list.cancel_reason ?? '—' }}</td>
                <td v-if="isAdmin" class="action">
                    <button
                        type="button"
                        class="trash"
                        aria-haspopup="dialog"
                        :aria-label="`Remove cancelled pick list ${list.id}`"
                        title="Remove"
                        @click="removing = list"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"
                            />
                        </svg>
                    </button>
                </td>
            </tr>
        </tbody>
    </table>

    <BaseModal
        :open="removing !== null"
        labelledby="remove-list-title"
        :locked="form.processing"
        @close="close"
    >
        <template v-if="removing">
            <h2 id="remove-list-title" class="modal-title">
                Remove pick list #{{ removing.id }}?
            </h2>
            <p class="modal-text">
                It's deleted from Recently cancelled for good. Nothing else
                changes: its garments already went back to the queue.
            </p>
            <p v-if="form.errors.pick_list" class="form-error" role="alert">
                {{ form.errors.pick_list }}
            </p>
            <div class="modal-actions">
                <button
                    type="button"
                    class="btn btn-outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    Keep it
                </button>
                <button
                    type="button"
                    class="btn btn-danger"
                    :disabled="form.processing"
                    @click="remove"
                >
                    {{ form.processing ? 'Removing…' : 'Remove' }}
                </button>
            </div>
        </template>
    </BaseModal>
</template>

<style scoped>
.action {
    width: 1%;
    text-align: right;
}
.trash {
    display: inline-flex;
    padding: 6px;
    border-radius: var(--radius-control);
    color: var(--color-text-muted);
    cursor: pointer;
}
.trash:hover {
    background-color: var(--color-surface-hover);
    color: var(--color-danger);
}
.trash svg {
    width: 18px;
    height: 18px;
}
.form-error {
    margin-top: 8px;
}
.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 20px;
}
</style>
