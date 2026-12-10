<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import CancelPickModal from '@/components/CancelPickModal.vue';
import CurrentUnitCard from '@/components/picking/CurrentUnitCard.vue';
import ListDoneCard from '@/components/picking/ListDoneCard.vue';
import PickListHeader from '@/components/picking/PickListHeader.vue';
import UnitStopList from '@/components/picking/UnitStopList.vue';
import pickingRoutes from '@/routes/picking';
import unitRoutes from '@/routes/picking/units';

const props = defineProps({
    pickList: { type: Object, required: true },
    // [{ value, label }]: the reasons a list can be cancelled for.
    cancelReasons: { type: Array, required: true },
});

// { id, in_hand_count } while the cancel modal is open, else null. The same modal as on the
// picking page; it asks why, then sends the picker back to all pick lists.
const cancelling = ref(null);

const page = usePage();
const error = computed(
    () => page.props.errors?.unit ?? page.props.errors?.pick_list,
);

const units = computed(() => props.pickList.units);
const isCancelled = computed(() => props.pickList.cancelled_at !== null);
// Nothing left to do on this list: finished, or cancelled and its units handed back.
const isComplete = computed(
    () => props.pickList.completed_at !== null || isCancelled.value,
);

// Still on the shelves, in walking order: the picker works through them one at a time.
const waiting = computed(() =>
    units.value.filter((unit) => unit.status === 'waiting'),
);
const current = computed(() => waiting.value[0]);
const upNext = computed(() => waiting.value[1]);
const pickedCount = computed(() => units.value.length - waiting.value.length);

// Picked but not yet scanned in at consolidation: what cancelling would put back on the shelves.
const inHandCount = computed(
    () => units.value.filter((unit) => unit.status === 'picked').length,
);

// The unit whose request is in flight, so no button can be pressed twice.
const busy = ref(null);

function send(method, url, id) {
    router.visit(url, {
        method,
        preserveScroll: true,
        onStart: () => (busy.value = id),
        onFinish: () => (busy.value = null),
    });
}

const pick = (unit) => send('post', unitRoutes.pick.url(unit.id), unit.id);
const unpick = (unit) =>
    send('delete', unitRoutes.unpick.url(unit.id), unit.id);
</script>

<template>
    <Head :title="`Pick list #${pickList.id}`" />
    <AppHeader />

    <main class="page pick-list">
        <div class="top-row">
            <Link :href="pickingRoutes.index.url()" class="back accent-link"
                >← All pick lists</Link
            >
            <!-- Only while the list is open. Cancelling sends the picker back to all pick lists. -->
            <button
                v-if="!isComplete"
                type="button"
                class="btn btn-danger-outline btn-small"
                aria-haspopup="dialog"
                :disabled="busy !== null"
                @click="
                    cancelling = { id: pickList.id, in_hand_count: inHandCount }
                "
            >
                Cancel pick
            </button>
        </div>

        <CancelPickModal
            :list="cancelling"
            :reasons="cancelReasons"
            @close="cancelling = null"
        />

        <PickListHeader
            :pick-list="pickList"
            :picked-count="pickedCount"
            :is-complete="isComplete"
            :is-cancelled="isCancelled"
        />

        <p v-if="error" class="alert-error" role="alert">{{ error }}</p>

        <CurrentUnitCard
            v-if="!isComplete && current"
            :unit="current"
            :total="units.length"
            :up-next="upNext"
            :busy="busy !== null"
            @pick="pick"
        />
        <ListDoneCard
            v-else
            :cancelled="isCancelled"
            :reason="pickList.cancel_reason"
        />

        <section aria-labelledby="all-heading">
            <h2 id="all-heading" class="section-title">All units</h2>
            <UnitStopList
                :units="units"
                :current="current"
                :is-complete="isComplete"
                :busy="busy !== null"
                @pick="pick"
                @unpick="unpick"
            />
        </section>
    </main>
</template>

<style scoped>
.pick-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
    max-width: 720px;
}
.top-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.back {
    font-weight: 600;
}
</style>
