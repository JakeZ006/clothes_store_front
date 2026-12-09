<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { formatValue } from '@/lib/format';

// Ranked rows drawn as horizontal bars. Every metric from app/Analytics returns this shape,
// so the same component can show products per manufacturer, most searched, most sold, etc.
const props = defineProps({
    // [{ id, label, value, swatch? }], already sorted by the server. A swatch is a CSS colour shown before the label.
    items: {
        type: Array,
        required: true,
    },
    // Word after each value, e.g. "products" or "sold". Read out by screen readers.
    unit: {
        type: String,
        default: '',
    },
    // How many rows to show before "Show all".
    limit: {
        type: Number,
        default: 10,
    },
    // How to show values: 'number' or 'money'.
    format: {
        type: String,
        default: 'number',
    },
    // Optional: (item) => url, to make each label a link. Return null to leave a row unlinked.
    href: {
        type: Function,
        default: null,
    },
});

const expanded = ref(false);

const visible = computed(() =>
    expanded.value ? props.items : props.items.slice(0, props.limit),
);

// Bars are scaled against the largest value, so the top row always fills the track.
const max = computed(() =>
    Math.max(1, ...props.items.map((item) => item.value)),
);

const width = (value) => `${(value / max.value) * 100}%`;
</script>

<template>
    <div>
        <ol class="bar-list">
            <li v-for="item in visible" :key="item.id" class="bar-row">
                <div class="bar-text">
                    <span
                        v-if="item.swatch"
                        class="swatch"
                        :style="{ backgroundColor: item.swatch }"
                        aria-hidden="true"
                    ></span>
                    <Link
                        v-if="href && href(item)"
                        :href="href(item)"
                        class="bar-label accent-link"
                        >{{ item.label }}</Link
                    >
                    <span v-else class="bar-label">{{ item.label }}</span>
                    <span class="bar-value">
                        {{ formatValue(item.value, format)
                        }}<span class="sr-only"> {{ unit }}</span>
                    </span>
                </div>
                <div class="bar-track" aria-hidden="true">
                    <div
                        class="bar-fill"
                        :style="{ width: width(item.value) }"
                    ></div>
                </div>
            </li>
        </ol>

        <button
            v-if="items.length > limit"
            type="button"
            class="toggle accent-link"
            @click="expanded = !expanded"
        >
            {{ expanded ? 'Show fewer' : `Show all ${items.length}` }}
        </button>
    </div>
</template>

<style scoped>
.bar-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.bar-text {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px 12px;
    margin-bottom: 4px;
    font-size: 0.875rem;
}
.bar-label {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
}
.bar-value {
    font-variant-numeric: tabular-nums;
    color: var(--color-text-secondary);
}
.bar-track {
    height: 8px;
    border-radius: var(--radius-pill);
    background-color: var(--color-accent-soft);
    overflow: hidden;
}
.bar-fill {
    height: 100%;
    border-radius: var(--radius-pill);
    background-color: var(--color-accent);
    transition: width 0.3s;
}
.toggle {
    margin-top: 16px;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
}
</style>
