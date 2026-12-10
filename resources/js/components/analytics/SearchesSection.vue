<script setup>
import AnalyticsCard from '@/components/analytics/AnalyticsCard.vue';
import AnalyticsSection from '@/components/analytics/AnalyticsSection.vue';
import ColumnChart from '@/components/analytics/ColumnChart.vue';
import { isAllZero, searchLink } from '@/components/analytics/helpers';
import RankedBarList from '@/components/analytics/RankedBarList.vue';
import StatTiles from '@/components/analytics/StatTiles.vue';

defineProps({
    // The searches section's deferred props by name; all present when `ready`.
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
    <AnalyticsSection id="searches" title="Searches" :loading :ready>
        <template #note>
            What shoppers typed into the search box. Capitals and extra spaces
            are ignored.
        </template>

        <StatTiles
            :tiles="metrics.searchSummary"
            :comparison="comparison ?? undefined"
        />

        <AnalyticsCard
            title="Searches"
            :description="`${perBucket}, with how many found nothing`"
            :empty="isAllZero(metrics.searchesOverTime)"
        >
            <template #empty>No searches in this period.</template>
            <ColumnChart
                :points="metrics.searchesOverTime"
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
                :empty="!metrics.topSearchTerms.length"
            >
                <template #empty>No searches in this period.</template>
                <RankedBarList
                    :items="metrics.topSearchTerms"
                    unit="searches"
                    :href="searchLink"
                />
            </AnalyticsCard>

            <AnalyticsCard
                title="Searches with no results"
                description="Things shoppers want that the shop doesn't have"
                :empty="!metrics.noResultSearches.length"
            >
                <template #empty>Every search found something.</template>
                <RankedBarList
                    :items="metrics.noResultSearches"
                    unit="searches"
                />
            </AnalyticsCard>
        </div>
    </AnalyticsSection>
</template>
