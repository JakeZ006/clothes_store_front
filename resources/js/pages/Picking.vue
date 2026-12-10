<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import CancelPickModal from '@/components/CancelPickModal.vue';
import CancelledListsTable from '@/components/picking/CancelledListsTable.vue';
import CompletedListsTable from '@/components/picking/CompletedListsTable.vue';
import OpenListsTable from '@/components/picking/OpenListsTable.vue';
import StartListPanel from '@/components/picking/StartListPanel.vue';

defineProps({
    // Newest first, with the reason; shown only when there are any.
    cancelledLists: { type: Array, required: true },
    openLists: { type: Array, required: true },
    completedLists: { type: Array, required: true },
    readyUnits: { type: Number, required: true },
    waitingForStockUnits: { type: Number, required: true },
    // The logged-in picker's own open list, if any.
    myOpenListId: { type: Number, default: null },
    // [{ value, label }]: the reasons a list can be cancelled for.
    cancelReasons: { type: Array, required: true },
});

// The list whose cancel modal is open. Cancelling asks why, then puts every unit back in the
// queue and anything already picked back on its shelf.
const cancelling = ref(null);
</script>

<template>
    <Head title="Picking" />
    <AppHeader />

    <main class="page picking">
        <header>
            <h1 class="page-title">Picking</h1>
            <p class="page-subtitle">
                Start a pick list, then follow it shelf by shelf.
            </p>
        </header>

        <StartListPanel
            :ready-units="readyUnits"
            :waiting-for-stock-units="waitingForStockUnits"
            :my-open-list-id="myOpenListId"
        />

        <!-- Only once a list has been cancelled: otherwise there's nothing to show. -->
        <section
            v-if="cancelledLists.length"
            aria-labelledby="cancelled-heading"
        >
            <h2 id="cancelled-heading" class="section-title">
                Recently cancelled
            </h2>
            <CancelledListsTable :lists="cancelledLists" />
        </section>

        <section aria-labelledby="open-heading">
            <h2 id="open-heading" class="section-title">In progress</h2>
            <OpenListsTable
                :lists="openLists"
                @cancel="(list) => (cancelling = list)"
            />
        </section>

        <CancelPickModal
            :list="cancelling"
            :reasons="cancelReasons"
            @close="cancelling = null"
        />

        <section aria-labelledby="done-heading">
            <h2 id="done-heading" class="section-title">Recently completed</h2>
            <CompletedListsTable :lists="completedLists" />
        </section>
    </main>
</template>

<style scoped>
.picking {
    display: flex;
    flex-direction: column;
    gap: 32px;
    max-width: 900px;
}
</style>
