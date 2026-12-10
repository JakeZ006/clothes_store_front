<script setup>
import { ref } from 'vue';

// Colour dropdown for the product filters: native <select> options can't show swatches,
// so it's a <details> list of radio buttons. v-model is the colour, '' for all colours;
// "pick" fires once one is chosen, after the list has closed.
const colour = defineModel({ type: String, required: true });

defineProps({
    colours: { type: Array, required: true },
});

const emit = defineEmits(['pick']);

const menu = ref(null);

function pick() {
    menu.value.open = false;
    emit('pick');
}
</script>

<template>
    <details ref="menu" class="colour-dropdown">
        <summary class="field select colour-summary" aria-label="Colour">
            <span class="colour-label">
                <span
                    v-if="colour"
                    class="swatch"
                    :style="{ backgroundColor: colour }"
                ></span>
                {{ colour || 'All colours' }}
            </span>
        </summary>

        <div class="colour-menu">
            <label class="colour-option">
                <input
                    v-model="colour"
                    class="sr-only"
                    type="radio"
                    name="colour"
                    value=""
                    @change="pick"
                />
                <span class="colour-label">All colours</span>
            </label>
            <label
                v-for="option in colours"
                :key="option"
                class="colour-option"
            >
                <input
                    v-model="colour"
                    class="sr-only"
                    type="radio"
                    name="colour"
                    :value="option"
                    @change="pick"
                />
                <span class="colour-label">
                    <span
                        class="swatch"
                        :style="{ backgroundColor: option }"
                    ></span>
                    {{ option }}
                </span>
            </label>
        </div>
    </details>
</template>

<style scoped>
/* Same look as the <select> filters beside it. */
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
</style>
