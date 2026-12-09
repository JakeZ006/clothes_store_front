<script setup>
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    manufacturers: { type: Array, required: true },
    materials: { type: Array, required: true },
    colours: { type: Array, required: true },
    maxPrice: { type: Number, required: true },
    filters: { type: Object, required: true },
});

// Price slider position, shown next to it as you drag. Starts at the applied filter, or the top price.
const priceLimit = ref(props.filters.max_price ?? props.maxPrice)

// Colour dropdown: native <select> options can't show swatches, so it's a <details> list of radio buttons.
const selectedColour = ref(props.filters.colour ?? '')
const colourMenu = ref(null)

// Close the list once a colour is picked.
function closeColourMenu() {
    colourMenu.value.open = false
}

</script>

<template>
    <form class="filters" action="/products" method="get">
        <!-- Keep any search from the navbar when filtering. -->
        <input v-if="filters.search" type="hidden" name="search" :value="filters.search" />

        <label class="filter">
            <select class="field filter-select" name="manufacturer">
                <option value="">All manufacturers</option>
                <option v-for="manufacturer in manufacturers" :key="manufacturer.id"
                    :value="manufacturer.id" :selected="String(manufacturer.id) === filters.manufacturer">
                    {{ manufacturer.name }}
                </option>
            </select>
        </label>

        <div class="filter">
            <details ref="colourMenu" class="colour-dropdown">
                <summary class="field filter-select colour-summary" aria-label="Colour">
                    <span class="colour-label">
                        <span v-if="selectedColour" class="swatch" :style="{ backgroundColor: selectedColour }"></span>
                        {{ selectedColour || 'All colours' }}
                    </span>
                </summary>

                <div class="colour-menu">
                    <label class="colour-option">
                        <input v-model="selectedColour" class="sr-only" type="radio" name="colour" value=""
                            @change="closeColourMenu" />
                        <span class="colour-label">All colours</span>
                    </label>
                    <label v-for="colour in colours" :key="colour" class="colour-option">
                        <input v-model="selectedColour" class="sr-only" type="radio" name="colour" :value="colour"
                            @change="closeColourMenu" />
                        <span class="colour-label">
                            <span class="swatch" :style="{ backgroundColor: colour }"></span>
                            {{ colour }}
                        </span>
                    </label>
                </div>
            </details>
        </div>

        <label class="filter">
            <select class="field filter-select" name="material">
                <option value="">All materials</option>
                <option v-for="material in materials" :key="material.id" :value="material.id"
                    :selected="String(material.id) === filters.material">
                    {{ material.name }}
                </option>
            </select>
        </label>

        <label class="filter price-filter">

            <input v-model="priceLimit" class="price-slider" type="range" name="max_price"
                min="0" :max="maxPrice" step="1" />
            <span class="price-range" aria-hidden="true">
                <span>£0</span>
                <span>£{{ priceLimit }}</span>
            </span>
        </label>

        <div class="filter-actions">
            <button class="btn btn-primary" type="submit">Apply</button>
            <Link href="/products" class="btn btn-outline">Show all</Link>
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
