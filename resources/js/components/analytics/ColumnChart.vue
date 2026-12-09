<script setup>
import { computed, ref, watch } from 'vue';
import { formatTick, formatValue, niceTicks } from '@/lib/format';

// One series of columns over time (or over bands, e.g. price ranges).
// points: [{ key, label, short, value, ...details }]. `label` is used in the tooltip and table, `short` on the axis.
const props = defineProps({
    points: {
        type: Array,
        required: true,
    },
    // Name of the measure, e.g. "Revenue". Used in the tooltip, the table and for screen readers.
    valueLabel: {
        type: String,
        required: true,
    },
    format: {
        type: String,
        default: 'number',
    },
    // Extra figures for the tooltip and table: [{ key: 'orders', label: 'Orders', format: 'number' }].
    details: {
        type: Array,
        default: () => [],
    },
    // Heading of the table view's first column.
    categoryLabel: {
        type: String,
        default: 'Date',
    },
    // Plot height in px. The x-axis labels sit below it, so the card grows to fit them.
    height: {
        type: Number,
        default: 200,
    },
});

const ticks = computed(() =>
    niceTicks(Math.max(0, ...props.points.map((point) => point.value))),
);
const top = computed(() => ticks.value[ticks.value.length - 1]);

const percent = (value) => `${(value / top.value) * 100}%`;

// Only the highest column gets a value on its cap; the axis, tooltip and table carry the rest.
const peakIndex = computed(() => {
    let peak = -1;

    props.points.forEach((point, i) => {
        if (
            point.value > 0 &&
            (peak === -1 || point.value > props.points[peak].value)
        ) {
            peak = i;
        }
    });

    return peak;
});

// Label at most ~7 x-axis positions, evenly spaced and always including the last, so they never collide.
const labelEvery = computed(() =>
    Math.max(1, Math.ceil(props.points.length / 7)),
);
const showAxisLabel = (i) =>
    (props.points.length - 1 - i) % labelEvery.value === 0;

const active = ref(null);

// The chart is one tab stop; the arrow keys, Home and End move between columns.
const focusIndex = ref(0);
const slots = ref([]);

// A new period can have fewer columns; start again from the first.
watch(
    () => props.points.length,
    () => (focusIndex.value = 0),
);

function onKeydown(event) {
    const last = props.points.length - 1;
    const moves = {
        ArrowRight: focusIndex.value + 1,
        ArrowLeft: focusIndex.value - 1,
        Home: 0,
        End: last,
    };

    if (!(event.key in moves)) {
        return;
    }

    event.preventDefault();
    focusIndex.value = Math.min(last, Math.max(0, moves[event.key]));
    slots.value[focusIndex.value]?.focus();
}

// Keep the tooltip inside the chart at the edges.
function tooltipAlign(i) {
    const position = (i + 0.5) / props.points.length;

    return position < 0.2 ? 'start' : position > 0.8 ? 'end' : 'center';
}
</script>

<template>
    <div class="column-chart">
        <div class="chart" :style="{ '--plot-height': `${height}px` }">
            <!-- Y-axis: clean round ticks, in full under 10,000. -->
            <div class="y-axis" aria-hidden="true">
                <span
                    v-for="tick in ticks"
                    :key="tick"
                    class="y-tick"
                    :style="{ bottom: percent(tick) }"
                >
                    {{ formatTick(tick, format, top) }}
                </span>
            </div>

            <div class="plot-area">
                <div class="plot">
                    <span
                        v-for="tick in ticks"
                        :key="tick"
                        class="gridline"
                        :class="{ baseline: tick === 0 }"
                        :style="{ bottom: percent(tick) }"
                        aria-hidden="true"
                    ></span>

                    <ul
                        class="columns"
                        :aria-label="`${valueLabel} by ${categoryLabel.toLowerCase()}. Use the arrow keys to move between columns.`"
                        @keydown="onKeydown"
                    >
                        <li
                            v-for="(point, i) in points"
                            :key="point.key"
                            class="slot"
                            :class="{ active: active === i }"
                            ref="slots"
                            :tabindex="i === focusIndex ? 0 : -1"
                            :aria-label="`${point.label}: ${formatValue(point.value, format)}`"
                            @pointerenter="active = i"
                            @pointerleave="active = null"
                            @focus="
                                active = i;
                                focusIndex = i;
                            "
                            @blur="active = null"
                        >
                            <span
                                v-if="point.value > 0"
                                class="bar"
                                :style="{ height: percent(point.value) }"
                            >
                                <span
                                    v-if="i === peakIndex"
                                    class="cap-label"
                                    aria-hidden="true"
                                >
                                    {{ formatValue(point.value, format) }}
                                </span>
                            </span>

                            <!-- Value leads, label follows; same on keyboard focus as on hover. -->
                            <span
                                v-if="active === i"
                                class="tooltip"
                                :class="tooltipAlign(i)"
                                role="tooltip"
                                :style="{
                                    bottom: `calc(${percent(point.value)} + 8px)`,
                                }"
                            >
                                <strong class="tooltip-value">{{
                                    formatValue(point.value, format)
                                }}</strong>
                                <span class="tooltip-label"
                                    >{{ valueLabel }} · {{ point.label }}</span
                                >
                                <span
                                    v-for="detail in details"
                                    :key="detail.key"
                                    class="tooltip-detail"
                                >
                                    {{
                                        formatValue(
                                            point[detail.key],
                                            detail.format,
                                        )
                                    }}
                                    {{ detail.label.toLowerCase() }}
                                </span>
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="x-axis" aria-hidden="true">
                    <span
                        v-for="(point, i) in points"
                        :key="point.key"
                        class="x-tick"
                    >
                        <span v-if="showAxisLabel(i)">{{
                            point.short ?? point.label
                        }}</span>
                    </span>
                </div>
            </div>
        </div>

        <!-- The table twin: every value, without hovering. -->
        <details class="table-view">
            <summary class="table-toggle accent-link">Show as table</summary>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ categoryLabel }}</th>
                            <th scope="col" class="number">{{ valueLabel }}</th>
                            <th
                                v-for="detail in details"
                                :key="detail.key"
                                scope="col"
                                class="number"
                            >
                                {{ detail.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="point in points" :key="point.key">
                            <th scope="row">{{ point.label }}</th>
                            <td class="number">
                                {{ formatValue(point.value, format) }}
                            </td>
                            <td
                                v-for="detail in details"
                                :key="detail.key"
                                class="number"
                            >
                                {{
                                    formatValue(
                                        point[detail.key],
                                        detail.format,
                                    )
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
</template>

<style scoped>
.chart {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 8px;
}
.y-axis {
    position: relative;
    height: var(--plot-height);
    min-width: 32px;
}
.y-tick {
    position: absolute;
    right: 0;
    transform: translateY(50%);
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    color: var(--color-text-muted);
    white-space: nowrap;
}
.plot-area {
    min-width: 0;
}
.plot {
    position: relative;
    height: var(--plot-height);
}
/* Solid hairlines, one step off the surface. */
.gridline {
    position: absolute;
    left: 0;
    right: 0;
    border-top: 1px solid var(--color-border);
}
.gridline.baseline {
    border-top-color: var(--color-border-strong);
}
.columns {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: stretch;
    gap: 2px;
}
/* The whole slot is the hit target, much bigger than the bar. */
.slot {
    position: relative;
    display: flex;
    flex: 1;
    align-items: flex-end;
    justify-content: center;
    min-width: 0;
    outline: none;
    cursor: default;
}
.slot:focus-visible {
    border-radius: 4px;
    box-shadow: inset 0 0 0 2px var(--color-accent-soft);
}
/* Thin column: max 24px, rounded data-end, square at the baseline. */
.bar {
    position: relative;
    width: min(24px, 100%);
    border-radius: 4px 4px 0 0;
    background-color: var(--color-accent);
    transition: opacity 0.1s;
}
.slot.active .bar {
    opacity: 0.75;
}
.cap-label {
    position: absolute;
    bottom: calc(100% + 4px);
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--color-text);
    white-space: nowrap;
}
.tooltip {
    position: absolute;
    z-index: 5;
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 10px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-control);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
    font-size: 0.8125rem;
    white-space: nowrap;
    pointer-events: none;
}
.tooltip.center {
    left: 50%;
    transform: translateX(-50%);
}
.tooltip.start {
    left: 0;
}
.tooltip.end {
    right: 0;
}
.tooltip-value {
    font-size: 0.9375rem;
    color: var(--color-text);
}
.tooltip-label,
.tooltip-detail {
    color: var(--color-text-secondary);
}
.x-axis {
    display: flex;
    gap: 2px;
    margin-top: 6px;
}
.x-tick {
    position: relative;
    flex: 1;
    min-width: 0;
    height: 1rem;
}
.x-tick span {
    position: absolute;
    left: 50%;
    transform: translateX(-50%);
    font-size: 0.75rem;
    color: var(--color-text-muted);
    white-space: nowrap;
}
.x-tick:first-child span {
    left: 0;
    transform: none;
}
.x-tick:last-child span {
    left: auto;
    right: 0;
    transform: none;
}

.table-view {
    margin-top: 12px;
    font-size: 0.875rem;
}
.table-toggle {
    width: fit-content;
    font-weight: 600;
    cursor: pointer;
}
.table-scroll {
    max-height: 280px;
    margin-top: 8px;
    overflow-y: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th,
td {
    padding: 6px 8px;
    border-bottom: 1px solid var(--color-border);
    text-align: left;
}
thead th {
    position: sticky;
    top: 0;
    background-color: var(--color-surface);
    font-weight: 600;
}
tbody th {
    font-weight: 400;
}
.number {
    text-align: right;
    font-variant-numeric: tabular-nums;
}
</style>
