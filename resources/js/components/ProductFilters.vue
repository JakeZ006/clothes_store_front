<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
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

// Colour dropdown: native <select> options can't show swatches, so it's a <details> list of radio buttons.
const selectedColour = ref(props.filters.colour ?? '');
const colourMenu = ref(null);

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

// Close the list once a colour is picked, and apply it.
function pickColour() {
    colourMenu.value.open = false;
    applyFilters();
}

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
    <form class="filters" @submit.prevent="applyFilters()">
        <label class="filter">
            <select
                v-model="selectedManufacturer"
                class="field filter-select"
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
            <details ref="colourMenu" class="colour-dropdown">
                <summary
                    class="field filter-select colour-summary"
                    aria-label="Colour"
                >
                    <span class="colour-label">
                        <span
                            v-if="selectedColour"
                            class="swatch"
                            :style="{ backgroundColor: selectedColour }"
                        ></span>
                        {{ selectedColour || 'All colours' }}
                    </span>
                </summary>

                <div class="colour-menu">
                    <label class="colour-option">
                        <input
                            v-model="selectedColour"
                            class="sr-only"
                            type="radio"
                            name="colour"
                            value=""
                            @change="pickColour"
                        />
                        <span class="colour-label">All colours</span>
                    </label>
                    <label
                        v-for="colour in colours"
                        :key="colour"
                        class="colour-option"
                    >
                        <input
                            v-model="selectedColour"
                            class="sr-only"
                            type="radio"
                            name="colour"
                            :value="colour"
                            @change="pickColour"
                        />
                        <span class="colour-label">
                            <span
                                class="swatch"
                                :style="{ backgroundColor: colour }"
                            ></span>
                            {{ colour }}
                        </span>
                    </label>
                </div>
            </details>
        </div>

        <label class="filter">
            <select
                v-model="selectedMaterial"
                class="field filter-select"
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
            <button class="btn btn-outline" type="button" @click="showAll">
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
    padding: 4px 16px 16px 16px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface-muted);
}
.filter {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 160px;
    flex: 1 1 160px;
}
.filter-select {
    padding: 0 36px 0 12px;
    background-color: var(--color-surface);
    /* Custom arrow so the dropdown matches the rest of the UI. */
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23888' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 16px;
    cursor: pointer;
}
/* ---------- Colour dropdown ---------- */
.colour-dropdown {
    position: relative;
}
.colour-summary {
    display: flex;
    align-items: center;
    list-style: none;
}
/* Hide the default disclosure triangle; the shared dropdown arrow is used instead. */
.colour-summary::-webkit-details-marker {
    display: none;
}
.colour-dropdown[open] .colour-summary {
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px var(--color-accent-soft);
}
.colour-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 20;
    max-height: 280px;
    overflow-y: auto;
    padding: 4px;
    border: 1px solid var(--color-border-strong);
    border-radius: var(--radius-control);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
}
.colour-option {
    display: flex;
    align-items: center;
    padding: 8px 10px;
    border-radius: var(--radius-control);
    cursor: pointer;
}
.colour-option:hover,
.colour-option:has(input:focus-visible) {
    background-color: var(--color-surface-hover);
}
.colour-option:has(input:checked) {
    background-color: var(--color-accent-soft);
    color: var(--color-accent);
    font-weight: 600;
}
.price-filter {
    flex: 2 1 220px;
}
.price-slider {
    width: 100%;
    height: 40px;
    accent-color: var(--color-accent);
    cursor: pointer;
}
.price-range {
    display: flex;
    justify-content: space-between;
    margin-top: -10px;
    font-size: 0.75rem;
    color: var(--color-text-subtle);
}
.filter-actions {
    display: flex;
    gap: 8px;
}
</style>
