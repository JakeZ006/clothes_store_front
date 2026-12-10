<script setup>
import { computed } from 'vue';
import { formatHeadline, formatValue } from '@/lib/format';

// A row of headline figures. Each tile: { key, label, value, previous, format, upIsGood }.
// When `previous` is set the tile shows the change, coloured by whether that change is good news.
const props = defineProps({
    tiles: {
        type: Array,
        required: true,
    },
    // What the change is measured against, e.g. "the previous 30 days".
    comparison: {
        type: String,
        default: 'the previous period',
    },
});

/**
 * The change from the previous period, or null when there's nothing to compare with.
 * Percentages change by points ("+2.4 pts"); everything else by percent ("+12%").
 */
function changeFor(tile) {
    if (
        tile.previous === null ||
        tile.previous === undefined ||
        tile.value === null ||
        tile.value === undefined
    ) {
        return null;
    }

    const difference = tile.value - tile.previous;

    if (tile.format !== 'percent' && tile.previous === 0) {
        // Up from nothing has no percentage; the tile's own value says enough.
        return difference === 0
            ? { text: 'No change', direction: 'none', tone: 'neutral' }
            : null;
    }

    const amount =
        tile.format === 'percent'
            ? difference
            : (difference / tile.previous) * 100;
    const rounded = Math.round(amount * 10) / 10;
    const direction = rounded > 0 ? 'up' : rounded < 0 ? 'down' : 'none';

    if (direction === 'none') {
        return { text: 'No change', direction, tone: 'neutral' };
    }

    const sign = rounded > 0 ? '+' : '−';
    const size = Math.abs(rounded).toLocaleString('en-GB');
    const good = (direction === 'up') === tile.upIsGood;

    return {
        text:
            tile.format === 'percent'
                ? `${sign}${size} pts`
                : `${sign}${size}%`,
        direction,
        tone: good ? 'good' : 'bad',
    };
}

// Each tile with its change, worked out once rather than for every place the template uses it.
const rows = computed(() =>
    props.tiles.map((tile) => ({ tile, change: changeFor(tile) })),
);
</script>

<template>
    <dl class="tiles">
        <div v-for="{ tile, change } in rows" :key="tile.key" class="tile">
            <dt class="tile-label">{{ tile.label }}</dt>
            <dd
                class="tile-value"
                :title="formatValue(tile.value, tile.format)"
            >
                {{ formatHeadline(tile.value, tile.format) }}
            </dd>
            <dd v-if="change" class="tile-change" :class="change.tone">
                <svg
                    v-if="change.direction !== 'none'"
                    class="change-icon"
                    viewBox="0 0 12 12"
                    aria-hidden="true"
                >
                    <path
                        v-if="change.direction === 'up'"
                        d="M6 2 10.5 9h-9z"
                    />
                    <path v-else d="M6 10 1.5 3h9z" />
                </svg>
                <span>{{ change.text }}</span>
                <span class="change-against">
                    vs {{ comparison }} ({{
                        formatValue(tile.previous, tile.format)
                    }})
                </span>
            </dd>
        </div>
    </dl>
</template>

<style scoped>
.tiles {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
    gap: 12px;
}
.tile {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 16px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
}
.tile-label {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
/* Proportional figures: tabular-nums makes large standalone numbers look loose. */
.tile-value {
    font-size: 1.625rem;
    font-weight: 600;
    line-height: 1.2;
}
.tile-change {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 2px 4px;
    font-size: 0.8125rem;
    font-weight: 600;
}
.change-icon {
    width: 10px;
    height: 10px;
    fill: currentColor;
}
.change-against {
    font-weight: 400;
    color: var(--color-text-muted);
}
.good {
    color: var(--color-success);
}
.bad {
    color: var(--color-danger);
}
.neutral {
    color: var(--color-text-muted);
}
</style>
