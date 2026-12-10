<script setup>
import { Link } from '@inertiajs/vue3';
import PickProgress from '@/components/picking/PickProgress.vue';
import { dateTime } from '@/lib/picking';
import pickingRoutes from '@/routes/picking';

// Pick lists still being picked, with their progress, Continue, and Cancel pick.
defineProps({
    lists: { type: Array, required: true },
});

// Cancel pick opens the page's cancel modal for that list.
const emit = defineEmits(['cancel']);
</script>

<template>
    <p v-if="!lists.length" class="muted">No pick lists in progress.</p>
    <table v-else class="data-table pick-lists">
        <thead>
            <tr>
                <th scope="col">List</th>
                <th scope="col">Picker</th>
                <th scope="col">Started</th>
                <th scope="col">Progress</th>
                <th scope="col">
                    <span class="sr-only">Actions</span>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="list in lists" :key="list.id">
                <td>#{{ list.id }}</td>
                <td>{{ list.picker_name }}</td>
                <td>{{ dateTime(list.created_at) }}</td>
                <td>
                    <PickProgress
                        :picked="list.picked_count"
                        :total="list.unit_count"
                        :label="`List ${list.id} progress`"
                        size="compact"
                    />
                </td>
                <td class="action">
                    <div class="action-buttons">
                        <button
                            type="button"
                            class="btn btn-danger-outline btn-small"
                            aria-haspopup="dialog"
                            :aria-label="`Cancel pick list ${list.id}`"
                            @click="emit('cancel', list)"
                        >
                            Cancel pick
                        </button>
                        <Link
                            :href="pickingRoutes.show.url(list.id)"
                            class="btn btn-outline btn-small"
                            >Continue</Link
                        >
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</template>

<style scoped>
.action {
    text-align: right;
}
.action-buttons {
    display: inline-flex;
    gap: 8px;
}
</style>
