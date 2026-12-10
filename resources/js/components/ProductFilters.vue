<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import ColourFilter from '@/components/products/ColourFilter.vue';
import productRoutes from '@/routes/products';

const props = defineProps({
    manufacturers: { type: Array, required: true },
    materials: { type: Array, required: true },
    colours: { type: Array, required: true },
    maxPrice: { type: Number, required: true },
    // An empty PHP array arrives as [] rather than {}.
    filters: { type: [Object, Array], required: true },
});

// Ids are kept as strings, as they arrive from the query string, so they match the <option> values.
const selectedManufacturer = ref(props.filters.manufacturer ?? '');
const selectedMaterial = ref(props.filters.material ?? '');

// Price slider position, shown next to it as you drag. Starts at the applied filter, or the top price.
const priceLimit = ref(Number(props.filters.max_price ?? props.maxPrice));

// '' for all colours.
const selectedColour = ref(props.filters.colour ?? '');

// How long the slider has to rest before its value is applied, so dragging sends one request, not dozens.
const SLIDER_DELAY_MS = 100;
let sliderTimer = null;

/**
 * Reload the product list with the current filters, keeping the navbar search.
 *
 * Only products and filters are fetched; the page keeps its state and scroll position.
 * The URL is replaced rather than pushed, so Back leaves the page instead of stepping through filters.
 */
function applyFilters({ keepSearch = true } = {}) {
    clearTimeout(sliderTimer);

    const params = {
        search: keepSearch ? props.filters.search : '',
        manufacturer: selectedManufacturer.value,
        material: selectedMaterial.value,
        colour: selectedColour.value,
        // At the top of the range the slider filters nothing, so leave it out of the URL.
        max_price: priceLimit.value < props.maxPrice ? priceLimit.value : '',
    };

    router.get(
        productRoutes.index.url(),
        Object.fromEntries(
            Object.entries(params).filter(
                ([, value]) => value !== '' && value != null,
            ),
        ),
        {
            only: ['products', 'filters'],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function applySliderSoon() {
    clearTimeout(sliderTimer);
    sliderTimer = setTimeout(applyFilters, SLIDER_DELAY_MS);
}

onBeforeUnmount(() => clearTimeout(sliderTimer));

// Clear every filter and the search.
function showAll() {
    selectedManufacturer.value = '';
    selectedMaterial.value = '';
    selectedColour.value = '';
    priceLimit.value = props.maxPrice;
    applyFilters({ keepSearch: false });
}
</script>

<template>
    <!-- Filters apply as they change: no Apply button. Enter doesn't trigger a full-page submit either. -->
    <form class="panel filters" @submit.prevent="applyFilters()">
        <label class="filter">
            <select
                v-model="selectedManufacturer"
                class="field select"
                name="manufacturer"
                aria-label="Manufacturer"
                @change="applyFilters()"
            >
                <option value="">All manufacturers</option>
                <option
                    v-for="manufacturer in manufacturers"
                    :key="manufacturer.id"
                    :value="String(manufacturer.id)"
                >
                    {{ manufacturer.name }}
                </option>
            </select>
        </label>

        <div class="filter">
            <ColourFilter
                v-model="selectedColour"
                :colours="colours"
                @pick="applyFilters()"
            />
        </div>

        <label class="filter">
            <select
                v-model="selectedMaterial"
                class="field select"
                name="material"
                aria-label="Material"
                @change="applyFilters()"
            >
                <option value="">All materials</option>
                <option
                    v-for="material in materials"
                    :key="material.id"
                    :value="String(material.id)"
                >
                    {{ material.name }}
                </option>
            </select>
        </label>

        <label class="price-filter filter">
            <input
                v-model.number="priceLimit"
                class="price-slider"
                type="range"
                name="max_price"
                aria-label="Maximum price"
                :aria-valuetext="`£${priceLimit}`"
                min="0"
                :max="maxPrice"
                step="1"
                @input="applySliderSoon"
            />
            <span class="price-range" aria-hidden="true">
                <span>£0</span>
                <span>£{{ priceLimit }}</span>
            </span>
        </label>

        <div class="filter-actions">
            <button class="btn btn-ghost" type="button" @click="showAll">
                Reset filters
            </button>
        </div>
    </form>
</template>

<style scoped>
.filters {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 12px 16px;
    padding: 8px 16px 14px;
}
.filter {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 160px;
    flex: 1 1 160px;
}
.price-filter {
    flex: 2 1 220px;
}
/* Our own track and thumb, so the slider matches the rest of the form. */
.price-slider {
    --fill: calc(100% * v-bind(priceLimit) / v-bind(maxPrice));
    width: 100%;
    height: 40px;
    background: transparent;
    appearance: none;
    cursor: pointer;
}
.price-slider::-webkit-slider-runnable-track {
    height: 4px;
    border-radius: var(--radius-pill);
    background: linear-gradient(
        to right,
        var(--color-accent) var(--fill),
        var(--color-border-strong) var(--fill)
    );
}
.price-slider::-moz-range-track {
    height: 4px;
    border-radius: var(--radius-pill);
    background: var(--color-border-strong);
}
.price-slider::-moz-range-progress {
    height: 4px;
    border-radius: var(--radius-pill);
    background: var(--color-accent);
}
.price-slider::-webkit-slider-thumb {
    width: 18px;
    height: 18px;
    margin-top: -7px;
    border: 2px solid var(--color-accent);
    border-radius: var(--radius-pill);
    background: var(--color-surface);
    box-shadow: var(--shadow-sm);
    appearance: none;
    transition: transform 0.15s;
}
.price-slider::-moz-range-thumb {
    width: 14px;
    height: 14px;
    border: 2px solid var(--color-accent);
    border-radius: var(--radius-pill);
    background: var(--color-surface);
    box-shadow: var(--shadow-sm);
}
.price-slider:active::-webkit-slider-thumb {
    transform: scale(1.15);
}
.price-range {
    display: flex;
    justify-content: space-between;
    margin-top: -10px;
    font-size: 0.75rem;
    font-variant-numeric: tabular-nums;
    color: var(--color-text-subtle);
}
/* The chosen limit, on the right. */
.price-range > :last-child {
    font-weight: 600;
    color: var(--color-text);
}
.filter-actions {
    display: flex;
    gap: 8px;
}
</style>
