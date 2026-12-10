<script setup>
import AnalyticsCard from '@/components/analytics/AnalyticsCard.vue';
import AnalyticsSection from '@/components/analytics/AnalyticsSection.vue';
import ColumnChart from '@/components/analytics/ColumnChart.vue';
import { filterLink, isAllZero, total } from '@/components/analytics/helpers';
import RankedBarList from '@/components/analytics/RankedBarList.vue';
import StatTiles from '@/components/analytics/StatTiles.vue';
import { formatValue } from '@/lib/format';

// The products for sale now, so no period comparison here.
defineProps({
    // The catalogue section's deferred props by name; all present when `ready`.
    metrics: { type: Object, required: true },
    loading: { type: Boolean, default: false },
    ready: { type: Boolean, default: false },
});
</script>

<template>
    <AnalyticsSection id="catalogue" title="Catalogue" :loading :ready>
        <template #note>
            The products for sale now. The period doesn't apply here.
        </template>

        <StatTiles :tiles="metrics.catalogueSummary" />

        <div class="widget-grid">
            <AnalyticsCard
                title="Products per manufacturer"
                :description="`${formatValue(total(metrics.productsPerManufacturer))} products across ${formatValue(metrics.productsPerManufacturer.length)} manufacturers`"
                :empty="!metrics.productsPerManufacturer.length"
            >
                <template #empty>No manufacturers yet.</template>
                <RankedBarList
                    :items="metrics.productsPerManufacturer"
                    unit="products"
                    :href="filterLink('manufacturer')"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Products per material"
                :empty="!metrics.productsPerMaterial.length"
            >
                <template #empty>No materials yet.</template>
                <RankedBarList
                    :items="metrics.productsPerMaterial"
                    unit="products"
                    :href="filterLink('material')"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Products per colour"
                :empty="!metrics.productsPerColour.length"
            >
                <template #empty>No products yet.</template>
                <RankedBarList
                    :items="metrics.productsPerColour"
                    unit="products"
                    :href="filterLink('colour')"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Prices"
                description="Number of products in each price band"
                :empty="isAllZero(metrics.priceRanges)"
            >
                <template #empty>No products yet.</template>
                <ColumnChart
                    :points="metrics.priceRanges"
                    value-label="Products"
                    category-label="Price"
                    :height="160"
                />
            </AnalyticsCard>
        </div>
    </AnalyticsSection>
</template>
