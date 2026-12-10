<script setup>
import { useForm } from '@inertiajs/vue3';
import pickingRoutes from '@/routes/picking';

// Shown when a list has nothing left to pick: the picker asks for the next one from here.
// The new list is made for whoever is logged in.
defineProps({
    // Cancelled rather than finished: its garments went back to the queue, so there's nothing
    // to take to consolidation.
    cancelled: { type: Boolean, default: false },
    // Why it was cancelled, e.g. "Started by mistake".
    reason: { type: String, default: null },
});

const newList = useForm({});
const requestNewList = () => newList.post(pickingRoutes.store.url());
</script>

<template>
    <section
        class="panel panel-raised done"
        :class="{ cancelled }"
        aria-live="polite"
    >
        <template v-if="cancelled">
            <p class="done-title">
                List cancelled<template v-if="reason">: {{ reason }}</template>.
            </p>
            <p class="muted">
                Its garments still to pick are back in the queue. Put anything
                picked but not scanned in back on its shelf.
            </p>
        </template>
        <template v-else>
            <p class="done-title">List done: every unit is picked.</p>
            <p class="muted">Take the garments on to consolidation.</p>
        </template>
        <button
            type="button"
            class="btn btn-accent btn-block big-button"
            :disabled="newList.processing"
            @click="requestNewList"
        >
            Request a new list
        </button>
    </section>
</template>

<style scoped>
.done {
    display: flex;
    flex-direction: column;
    gap: 16px;
    border-color: var(--color-success);
}
.done.cancelled {
    border-color: var(--color-border-strong);
}
.done-title {
    font-size: 1.125rem;
    font-weight: 700;
}
</style>
