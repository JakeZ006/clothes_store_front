<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { computed, reactive, watchEffect } from 'vue';
import CatalogueSection from '@/components/analytics/CatalogueSection.vue';
import PeriodHeader from '@/components/analytics/PeriodHeader.vue';
import SalesSection from '@/components/analytics/SalesSection.vue';
import SearchesSection from '@/components/analytics/SearchesSection.vue';
import AppHeader from '@/components/AppHeader.vue';

// Each section's metrics are deferred props (see AnalyticsController::SECTIONS), loaded after the page
// appears. To add a widget: add its metric to AnalyticsController, its name here, and a card to the
// section's component.
const SECTIONS = {
    sales: [
        'salesSummary',
        'revenueOverTime',
        'bestSellingProducts',
        'revenueByManufacturer',
        'revenueByMaterial',
        'ordersByDevice',
        'ordersByCity',
    ],
    searches: [
        'searchSummary',
        'searchesOverTime',
        'topSearchTerms',
        'noResultSearches',
    ],
    catalogue: [
        'catalogueSummary',
        'productsPerManufacturer',
        'productsPerMaterial',
        'productsPerColour',
        'priceRanges',
    ],
};

const page = usePage();
const period = computed(() => page.props.period);

// When the period changes, each section keeps showing its previous figures (faded) until the new
// ones arrive, rather than flashing back to a skeleton.
const cache = reactive({});

watchEffect(() => {
    for (const name of Object.values(SECTIONS).flat()) {
        if (page.props[name] !== undefined) {
            cache[name] = page.props[name];
        }
    }
});

const data = (name) => page.props[name] ?? cache[name];

// Props for a section component: its metrics by name, whether they're loading, and whether all have a value.
const section = (key) => ({
    metrics: Object.fromEntries(
        SECTIONS[key].map((name) => [name, data(name)]),
    ),
    loading: SECTIONS[key].some((name) => page.props[name] === undefined),
    ready: SECTIONS[key].every((name) => data(name) !== undefined),
});

// "the previous 30 days", or null for all time (nothing to compare with).
const comparison = computed(() =>
    period.value.key === 'all'
        ? null
        : period.value.label.replace(/^Last/, 'the previous'),
);
const perBucket = computed(
    () =>
        ({ day: 'Per day', week: 'Per week', month: 'Per month' })[
            period.value.bucket
        ],
);
</script>

<template>
    <Head title="Analytics" />

    <AppHeader />

    <main class="page">
        <PeriodHeader :period />

        <SalesSection
            v-bind="section('sales')"
            :comparison
            :per-bucket="perBucket"
        />

        <SearchesSection
            v-bind="section('searches')"
            :comparison
            :per-bucket="perBucket"
        />

        <CatalogueSection v-bind="section('catalogue')" />
    </main>
</template>
