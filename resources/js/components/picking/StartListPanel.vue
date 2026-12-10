<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { plural } from '@/lib/picking';
import pickingRoutes from '@/routes/picking';

// How much is waiting to be picked, and the button to start (or carry on with) a list.
// Lists are made for whoever is logged in: no name to type.
const props = defineProps({
    readyUnits: { type: Number, required: true },
    waitingForStockUnits: { type: Number, required: true },
    // The logged-in picker's own open list, if any.
    myOpenListId: { type: Number, default: null },
});

const page = usePage();
const pickerName = computed(() => page.props.auth?.user?.name);

const form = useForm({});
const startList = () => form.post(pickingRoutes.store.url());

const canStart = computed(() => !form.processing && props.readyUnits > 0);
</script>

<template>
    <section class="panel" aria-labelledby="start-heading">
        <h2 id="start-heading" class="section-title">Start a pick list</h2>
        <p class="muted">
            <strong>{{ plural(readyUnits, 'unit') }}</strong> ready to pick.
            <template v-if="waitingForStockUnits">
                {{ plural(waitingForStockUnits, 'unit') }} waiting for stock.
            </template>
        </p>

        <div class="start-row">
            <p v-if="pickerName" class="muted">
                Picking as <strong>{{ pickerName }}</strong>
            </p>
            <Link
                v-if="myOpenListId"
                :href="pickingRoutes.show.url(myOpenListId)"
                class="btn btn-accent"
                >Continue your list</Link
            >
            <button
                v-else
                type="button"
                class="btn btn-accent"
                :disabled="!canStart"
                @click="startList"
            >
                Start picking
            </button>
        </div>
        <p v-if="form.errors.pick_list" class="form-error">
            {{ form.errors.pick_list }}
        </p>
    </section>
</template>

<style scoped>
.start-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 16px;
}
.form-error {
    margin-top: 8px;
}

@media (max-width: 640px) {
    .start-row .btn {
        justify-content: center;
        width: 100%;
    }
}
</style>
