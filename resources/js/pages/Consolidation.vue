<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import PigeonholeGrid from '@/components/consolidation/PigeonholeGrid.vue';
import RecentPickList from '@/components/consolidation/RecentPickList.vue';
import ScanBox from '@/components/consolidation/ScanBox.vue';
import ScanResult from '@/components/consolidation/ScanResult.vue';

const props = defineProps({
    // [{ id, code, order_reference, units_in, units_total, complete }] in code order.
    pigeonholes: { type: Array, required: true },
    // Where the last scanned garment goes, or null.
    scan: { type: Object, default: null },
    // The logged-in user's most recent pick list with anything picked, or null.
    recentList: { type: Object, default: null },
});

// The pick list's Scan buttons go through the scan box, as if the ID had been scanned.
const scanBox = ref(null);
const scanning = computed(() => scanBox.value?.processing ?? false);

const leftToScan = computed(
    () =>
        props.recentList?.units.filter((unit) => unit.status === 'picked')
            .length ?? 0,
);

// A refused scan: not picked yet, unknown ID, cancelled order, no free pigeonhole…
const page = usePage();
const error = computed(
    () => page.props.errors?.unit ?? page.props.errors?.unit_id ?? null,
);
</script>

<template>
    <Head title="Consolidation" />
    <AppHeader />

    <main class="page consolidation">
        <header>
            <h1 class="page-title">Consolidation</h1>
            <p class="page-subtitle">
                Scan each picked garment and put it where it says.
            </p>
        </header>

        <ScanBox ref="scanBox" />

        <ScanResult :scan="error ? null : scan" :error="error" />

        <!-- Side by side on a wide screen: what you've brought over, and where it all is. -->
        <div class="columns" :class="{ single: !recentList }">
            <section v-if="recentList" aria-labelledby="recent-heading">
                <h2 id="recent-heading" class="section-title">
                    Your last pick list (#{{ recentList.id }})
                    <span class="muted count">
                        {{
                            leftToScan
                                ? `${leftToScan} to scan`
                                : 'All scanned in'
                        }}
                    </span>
                </h2>
                <RecentPickList
                    :list="recentList"
                    :busy="scanning"
                    @scan="(id) => scanBox.scan(id)"
                />
            </section>

            <section aria-labelledby="pigeonholes-heading">
                <h2 id="pigeonholes-heading" class="section-title">
                    Pigeonholes
                </h2>
                <PigeonholeGrid
                    :pigeonholes="pigeonholes"
                    :latest="error ? null : scan?.pigeonhole"
                />
            </section>
        </div>
    </main>
</template>

<style scoped>
.consolidation {
    display: flex;
    flex-direction: column;
    gap: 24px;
    max-width: 1200px;
}
.columns {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}
.columns.single {
    grid-template-columns: minmax(0, 1fr);
}
@media (max-width: 900px) {
    .columns {
        grid-template-columns: minmax(0, 1fr);
    }
}
.count {
    margin-left: 8px;
    font-size: 0.875rem;
    font-weight: 600;
}
</style>
