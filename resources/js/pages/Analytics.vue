<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, reactive, watchEffect } from 'vue';
import AnalyticsCard from '@/components/analytics/AnalyticsCard.vue';
import ColumnChart from '@/components/analytics/ColumnChart.vue';
import RankedBarList from '@/components/analytics/RankedBarList.vue';
import StatTiles from '@/components/analytics/StatTiles.vue';
import AppHeader from '@/components/AppHeader.vue';
import { formatValue } from '@/lib/format';
import { analytics } from '@/routes';
import productRoutes from '@/routes/products';

// Each section's metrics are deferred props (see AnalyticsController::SECTIONS), loaded after the page
// appears. To add a widget: add its metric to AnalyticsController, its name here, and a card below.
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
const isLoading = (section) =>
    SECTIONS[section].some((name) => page.props[name] === undefined);
const hasData = (section) =>
    SECTIONS[section].every((name) => data(name) !== undefined);

// "the previous 30 days", or null for all time (nothing to compare with).
const comparison = computed(() =>
    period.value.key === 'all'
        ? null
        : period.value.label.replace(/^Last/, 'the previous'),
);
const since = computed(() =>
    period.value.start
        ? new Date(period.value.start).toLocaleDateString('en-GB', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          })
        : null,
);
const perBucket = computed(
    () =>
        ({ day: 'Per day', week: 'Per week', month: 'Per month' })[
            period.value.bucket
        ],
);

const total = (rows) => rows.reduce((sum, row) => sum + row.value, 0);
const isAllZero = (points) => points.every((point) => point.value === 0);

// Links from a row to the matching products. Ids that aren't numbers (e.g. deleted products) aren't linked.
const productLink = (item) =>
    typeof item.id === 'number' ? productRoutes.show.url(item.id) : null;
// Colours are filtered by name; manufacturers and materials by id.
const filterLink = (filter) => (item) =>
    filter === 'colour' || typeof item.id === 'number'
        ? productRoutes.index.url({ query: { [filter]: item.id } })
        : null;
const searchLink = (item) =>
    productRoutes.index.url({ query: { search: item.id } });
</script>

<template>
    <Head title="Analytics" />

    <AppHeader />

    <main class="page">
        <!-- One filter row above everything it scopes. -->
        <div class="page-head">
            <div>
                <h1 class="title">Analytics</h1>
                <p class="subtitle">
                    {{ period.label
                    }}<template v-if="since">, since {{ since }}</template>
                </p>
            </div>

            <nav class="period-picker" aria-label="Period">
                <Link
                    v-for="option in period.options"
                    :key="option.key"
                    :href="analytics.url({ query: { period: option.key } })"
                    class="period-option"
                    :class="{ selected: option.key === period.key }"
                    :aria-current="
                        option.key === period.key ? 'true' : undefined
                    "
                    preserve-state
                    preserve-scroll
                >
                    {{ option.label.replace('Last ', '') }}
                </Link>
            </nav>
        </div>

        <!-- ---------- Sales ---------- -->
        <section
            class="section"
            aria-labelledby="sales-heading"
            :aria-busy="isLoading('sales')"
            :class="{ stale: isLoading('sales') && hasData('sales') }"
        >
            <header class="section-head">
                <h2 id="sales-heading" class="section-title">Sales</h2>
                <p class="section-note">
                    Orders placed in this period.<template v-if="comparison">
                        Changes are against {{ comparison }}.</template
                    >
                </p>
            </header>

            <template v-if="hasData('sales')">
                <StatTiles
                    :tiles="data('salesSummary')"
                    :comparison="comparison ?? undefined"
                />

                <AnalyticsCard
                    title="Revenue"
                    :description="`${perBucket}, with the number of orders in each`"
                    :empty="isAllZero(data('revenueOverTime'))"
                >
                    <template #empty>No orders in this period.</template>
                    <ColumnChart
                        :points="data('revenueOverTime')"
                        value-label="Revenue"
                        format="money"
                        :details="[
                            {
                                key: 'orders',
                                label: 'Orders',
                                format: 'number',
                            },
                        ]"
                    />
                </AnalyticsCard>

                <div class="widget-grid">
                    <AnalyticsCard
                        title="Best-selling products"
                        :description="`${formatValue(total(data('bestSellingProducts')))} items sold`"
                        :empty="!data('bestSellingProducts').length"
                    >
                        <template #empty>Nothing sold in this period.</template>
                        <RankedBarList
                            :items="data('bestSellingProducts')"
                            unit="sold"
                            :href="productLink"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Revenue by manufacturer"
                        :empty="!data('revenueByManufacturer').length"
                    >
                        <template #empty>Nothing sold in this period.</template>
                        <RankedBarList
                            :items="data('revenueByManufacturer')"
                            format="money"
                            :href="filterLink('manufacturer')"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Revenue by material"
                        :empty="!data('revenueByMaterial').length"
                    >
                        <template #empty>Nothing sold in this period.</template>
                        <RankedBarList
                            :items="data('revenueByMaterial')"
                            format="money"
                            :href="filterLink('material')"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Orders by device"
                        :empty="!data('ordersByDevice').length"
                    >
                        <template #empty>No orders in this period.</template>
                        <RankedBarList
                            :items="data('ordersByDevice')"
                            unit="orders"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Orders by town or city"
                        :empty="!data('ordersByCity').length"
                    >
                        <template #empty>No orders in this period.</template>
                        <RankedBarList
                            :items="data('ordersByCity')"
                            unit="orders"
                        />
                    </AnalyticsCard>
                </div>
            </template>

            <div v-else class="skeleton-section" aria-label="Loading sales">
                <div class="skeleton tiles-skeleton"></div>
                <div class="skeleton chart-skeleton"></div>
            </div>
        </section>

        <!-- ---------- Searches ---------- -->
        <section
            class="section"
            aria-labelledby="searches-heading"
            :aria-busy="isLoading('searches')"
            :class="{ stale: isLoading('searches') && hasData('searches') }"
        >
            <header class="section-head">
                <h2 id="searches-heading" class="section-title">Searches</h2>
                <p class="section-note">
                    What shoppers typed into the search box. Capitals and extra
                    spaces are ignored.
                </p>
            </header>

            <template v-if="hasData('searches')">
                <StatTiles
                    :tiles="data('searchSummary')"
                    :comparison="comparison ?? undefined"
                />

                <AnalyticsCard
                    title="Searches"
                    :description="`${perBucket}, with how many found nothing`"
                    :empty="isAllZero(data('searchesOverTime'))"
                >
                    <template #empty>No searches in this period.</template>
                    <ColumnChart
                        :points="data('searchesOverTime')"
                        value-label="Searches"
                        :details="[
                            {
                                key: 'noResults',
                                label: 'With no results',
                                format: 'number',
                            },
                        ]"
                    />
                </AnalyticsCard>

                <div class="widget-grid">
                    <AnalyticsCard
                        title="Most searched"
                        :empty="!data('topSearchTerms').length"
                    >
                        <template #empty>No searches in this period.</template>
                        <RankedBarList
                            :items="data('topSearchTerms')"
                            unit="searches"
                            :href="searchLink"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Searches with no results"
                        description="Things shoppers want that the shop doesn't have"
                        :empty="!data('noResultSearches').length"
                    >
                        <template #empty
                            >Every search found something.</template
                        >
                        <RankedBarList
                            :items="data('noResultSearches')"
                            unit="searches"
                        />
                    </AnalyticsCard>
                </div>
            </template>

            <div v-else class="skeleton-section" aria-label="Loading searches">
                <div class="skeleton tiles-skeleton"></div>
                <div class="skeleton chart-skeleton"></div>
            </div>
        </section>

        <!-- ---------- Catalogue ---------- -->
        <section
            class="section"
            aria-labelledby="catalogue-heading"
            :aria-busy="isLoading('catalogue')"
            :class="{ stale: isLoading('catalogue') && hasData('catalogue') }"
        >
            <header class="section-head">
                <h2 id="catalogue-heading" class="section-title">Catalogue</h2>
                <p class="section-note">
                    The products for sale now. The period doesn't apply here.
                </p>
            </header>

            <template v-if="hasData('catalogue')">
                <StatTiles :tiles="data('catalogueSummary')" />

                <div class="widget-grid">
                    <AnalyticsCard
                        title="Products per manufacturer"
                        :description="`${formatValue(total(data('productsPerManufacturer')))} products across ${formatValue(data('productsPerManufacturer').length)} manufacturers`"
                        :empty="!data('productsPerManufacturer').length"
                    >
                        <template #empty>No manufacturers yet.</template>
                        <RankedBarList
                            :items="data('productsPerManufacturer')"
                            unit="products"
                            :href="filterLink('manufacturer')"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Products per material"
                        :empty="!data('productsPerMaterial').length"
                    >
                        <template #empty>No materials yet.</template>
                        <RankedBarList
                            :items="data('productsPerMaterial')"
                            unit="products"
                            :href="filterLink('material')"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Products per colour"
                        :empty="!data('productsPerColour').length"
                    >
                        <template #empty>No products yet.</template>
                        <RankedBarList
                            :items="data('productsPerColour')"
                            unit="products"
                            :href="filterLink('colour')"
                        />
                    </AnalyticsCard>

                    <AnalyticsCard
                        title="Prices"
                        description="Number of products in each price band"
                        :empty="isAllZero(data('priceRanges'))"
                    >
                        <template #empty>No products yet.</template>
                        <ColumnChart
                            :points="data('priceRanges')"
                            value-label="Products"
                            category-label="Price"
                            :height="160"
                        />
                    </AnalyticsCard>
                </div>
            </template>

            <div v-else class="skeleton-section" aria-label="Loading catalogue">
                <div class="skeleton tiles-skeleton"></div>
                <div class="skeleton chart-skeleton"></div>
            </div>
        </section>
    </main>
</template>

<style scoped>
.page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 8px;
}
.title {
    font-size: 1.5rem;
    font-weight: 600;
}
.subtitle {
    color: var(--color-text-muted);
}

/* Period presets as one segmented control. */
.period-picker {
    display: flex;
    flex-wrap: wrap;
    padding: 3px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-control);
    background-color: var(--color-surface-muted);
}
.period-option {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-secondary);
    white-space: nowrap;
}
.period-option:hover {
    color: var(--color-text);
}
.period-option.selected {
    background-color: var(--color-surface);
    box-shadow: 0 1px 2px rgb(0 0 0 / 0.08);
    color: var(--color-text);
}

.section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 32px;
    transition: opacity 0.2s;
}
/* Reloading after a period change: keep the old figures, faded, so nothing jumps. */
.section.stale {
    opacity: 0.5;
}
.section-head {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--color-border);
}
.section-title {
    font-size: 1.25rem;
    font-weight: 700;
}
.section-note {
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
.widget-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
    gap: 16px;
    align-items: start;
}

.skeleton-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.skeleton {
    border-radius: var(--radius-card);
    background-color: var(--color-surface-hover);
    animation: pulse 1.2s ease-in-out infinite;
}
.tiles-skeleton {
    height: 104px;
}
.chart-skeleton {
    height: 300px;
}
@keyframes pulse {
    50% {
        opacity: 0.5;
    }
}
@media (prefers-reduced-motion: reduce) {
    .skeleton {
        animation: none;
    }
}
</style>
