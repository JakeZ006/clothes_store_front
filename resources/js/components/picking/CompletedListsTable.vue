<script setup>
import { Link } from '@inertiajs/vue3';
import { dateTime } from '@/lib/picking';
import pickingRoutes from '@/routes/picking';

// Recently finished pick lists: who picked them, when, and how many units.
defineProps({
    lists: { type: Array, required: true },
});
</script>

<template>
    <p v-if="!lists.length" class="muted">No pick lists completed yet.</p>
    <table v-else class="data-table pick-lists">
        <thead>
            <tr>
                <th scope="col">List</th>
                <th scope="col">Picker</th>
                <th scope="col">Started</th>
                <th scope="col">Completed</th>
                <th scope="col">Units</th>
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
                <td>{{ dateTime(list.completed_at) }}</td>
                <td>{{ list.unit_count }}</td>
            </tr>
        </tbody>
    </table>
</template>
