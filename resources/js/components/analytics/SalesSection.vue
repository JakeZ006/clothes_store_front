<script setup>
import AnalyticsCard from '@/components/analytics/AnalyticsCard.vue';
import AnalyticsSection from '@/components/analytics/AnalyticsSection.vue';
import ColumnChart from '@/components/analytics/ColumnChart.vue';
import {
    filterLink,
    isAllZero,
    productLink,
    total,
} from '@/components/analytics/helpers';
import RankedBarList from '@/components/analytics/RankedBarList.vue';
import StatTiles from '@/components/analytics/StatTiles.vue';
import { formatValue } from '@/lib/format';

defineProps({
    // The sales section's deferred props by name; all present when `ready`.
    metrics: { type: Object, required: true },
    loading: { type: Boolean, default: false },
    ready: { type: Boolean, default: false },
    // "the previous 30 days", or null for all time.
    comparison: { type: String, default: null },
    // "Per day", "Per week" or "Per month".
    perBucket: { type: String, default: '' },
});
</script>

<template>
    <AnalyticsSection id="sales" title="Sales" :loading :ready>
        <template #note>
            Orders placed in this period.<template v-if="comparison">
                Changes are against {{ comparison }}.</template
            >
        </template>

        <StatTiles
            :tiles="metrics.salesSummary"
            :comparison="comparison ?? undefined"
        />

        <AnalyticsCard
            title="Revenue"
            :description="`${perBucket}, with the number of orders in each`"
            :empty="isAllZero(metrics.revenueOverTime)"
        >
            <template #empty>No orders in this period.</template>
            <ColumnChart
                :points="metrics.revenueOverTime"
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
                :description="`${formatValue(total(metrics.bestSellingProducts))} items sold`"
                :empty="!metrics.bestSellingProducts.length"
            >
                <template #empty>Nothing sold in this period.</template>
                <RankedBarList
                    :items="metrics.bestSellingProducts"
                    unit="sold"
                    :href="productLink"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Revenue by manufacturer"
                :empty="!metrics.revenueByManufacturer.length"
            >
                <template #empty>Nothing sold in this period.</template>
                <RankedBarList
                    :items="metrics.revenueByManufacturer"
                    format="money"
                    :href="filterLink('manufacturer')"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Revenue by material"
                :empty="!metrics.revenueByMaterial.length"
            >
                <template #empty>Nothing sold in this period.</template>
                <RankedBarList
                    :items="metrics.revenueByMaterial"
                    format="money"
                    :href="filterLink('material')"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Orders by device"
                :empty="!metrics.ordersByDevice.length"
            >
                <template #empty>No orders in this period.</template>
                <RankedBarList :items="metrics.ordersByDevice" unit="orders" />
            </AnalyticsCard>

            <AnalyticsCard
                title="Orders by town or city"
                :empty="!metrics.ordersByCity.length"
            >
                <template #empty>No orders in this period.</template>
                <RankedBarList :items="metrics.ordersByCity" unit="orders" />
            </AnalyticsCard>
        </div>
    </AnalyticsSection>
</template>
