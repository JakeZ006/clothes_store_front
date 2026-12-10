<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { grams } from '@/lib/packing';
import packingRoutes from '@/routes/packing';

// Weigh the garments, choose the packaging, then pack. The recommended packaging follows the
// weighed weight, so a heavier order can move up a size; the packer can pick something bigger,
// but never something too small. The server checks both again (App\Services\Packing::pack()).
const props = defineProps({
    // From App\Services\Packing::prepare().
    order: { type: Object, required: true },
});

const form = useForm({ weight: '', packaging_id: null });

// The typed weight as whole grams, or null until it is one.
const weighed = computed(() => {
    const text = String(form.weight).trim();
    const value = Number(text);

    return text !== '' && Number.isInteger(value) && value > 0 ? value : null;
});

// Every packaging, and whether it can take these garments at the typed weight (or the expected
// one until a weight is typed): the same rule as Packaging::fits(). Comes smallest first.
const options = computed(() => {
    const weight = weighed.value ?? props.order.expected_weight;

    return props.order.packaging_options.map((option) => ({
        ...option,
        fits:
            option.max_units >= props.order.unit_count &&
            option.max_weight >= weight,
    }));
});

// The recommendation: the smallest that fits.
const recommended = computed(
    () => options.value.find((option) => option.fits) ?? null,
);

// What the packer picked, or null to follow the recommendation as the weight changes. A pick
// that stops fitting (the weight went up) falls back to the recommendation.
const picked = ref(null);

const selectedId = computed({
    get: () =>
        options.value.some(
            (option) => option.id === picked.value && option.fits,
        )
            ? picked.value
            : (recommended.value?.id ?? null),
    set: (id) => {
        picked.value = id === recommended.value?.id ? null : id;
    },
});

const packaging = computed(
    () =>
        options.value.find((option) => option.id === selectedId.value) ?? null,
);

const isRecommended = computed(
    () => packaging.value !== null && packaging.value === recommended.value,
);

function optionLabel(option) {
    const limits = `holds ${option.max_units}, up to ${grams(option.max_weight)}`;

    if (option === recommended.value) {
        return `${option.name} (recommended) · ${limits}`;
    }

    return option.fits
        ? `${option.name} · ${limits}`
        : `${option.name} · too small: ${limits}`;
}

// Warn while typing, before the server refuses: outside the range it accepts (min_weight to
// max_weight; no max when some weights are unknown), a garment is probably missing or extra.
const warning = computed(() => {
    const weight = weighed.value;

    if (weight === null) {
        return null;
    }

    const difference = weight - props.order.expected_weight;

    if (weight < props.order.min_weight) {
        return `${grams(-difference)} lighter than expected: check for a missing garment.`;
    }

    if (props.order.max_weight !== null && weight > props.order.max_weight) {
        return `${grams(difference)} heavier than expected: check for an extra garment.`;
    }

    return null;
});

function pack() {
    form.transform((data) => ({
        ...data,
        packaging_id: selectedId.value,
    })).post(packingRoutes.pack.url(props.order.id), { preserveScroll: true });
}
</script>

<template>
    <form class="pack-form" @submit.prevent="pack">
        <!-- Side by side, filling the row: the weight first, then what it goes in. -->
        <div class="fields">
            <div class="field-column">
                <label for="pack-weight" class="label"
                    >Weigh the garments</label
                >
                <div class="weight-field">
                    <input
                        id="pack-weight"
                        v-model="form.weight"
                        v-focus
                        class="field weight-input"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        placeholder="Weight"
                        aria-describedby="pack-weight-hint"
                        :aria-invalid="form.errors.weight ? 'true' : undefined"
                        :readonly="form.processing"
                    />
                    <span class="unit" aria-hidden="true">g</span>
                </div>
                <p id="pack-weight-hint" class="muted hint">
                    Expected about {{ grams(order.expected_weight) }} (±{{
                        grams(order.weight_tolerance)
                    }}).
                </p>
                <p v-if="warning && !form.errors.weight" class="warning">
                    {{ warning }}
                </p>
            </div>

            <div class="field-column">
                <label for="pack-packaging" class="label">Packaging</label>
                <!-- Too-small packaging is disabled (greyed out); the recommendation is marked
                     "(recommended)" and highlighted in the open list. -->
                <select
                    id="pack-packaging"
                    v-model="selectedId"
                    class="field form-input select packaging-select"
                    :disabled="form.processing || !recommended"
                    :aria-invalid="form.errors.packaging ? 'true' : undefined"
                    aria-describedby="pack-packaging-hint"
                >
                    <option
                        v-for="option in options"
                        :key="option.id"
                        :value="option.id"
                        :disabled="!option.fits"
                        :class="{ 'is-recommended': option === recommended }"
                    >
                        {{ optionLabel(option) }}
                    </option>
                </select>
                <p id="pack-packaging-hint" class="muted hint">
                    <span v-if="!recommended" class="danger"
                        >Too heavy for any packaging: split the parcel.</span
                    >
                    <template v-else-if="isRecommended"
                        >The smallest that fits.</template
                    >
                    <template v-else
                        >Bigger than needed: a {{ recommended.name }} would
                        do.</template
                    >
                </p>
            </div>
        </div>

        <p
            v-if="
                form.errors.weight || form.errors.packaging || form.errors.order
            "
            class="form-error"
            role="alert"
        >
            {{
                form.errors.weight ?? form.errors.packaging ?? form.errors.order
            }}
        </p>

        <!-- The order's garments and address cards, between the fields and the Pack button. -->
        <div class="details">
            <slot />
        </div>

        <!-- At the very bottom. Enter in the weight box packs too: it's the form's submit button. -->
        <button
            type="submit"
            class="btn btn-accent btn-block pack-button"
            :disabled="form.processing || weighed === null || !packaging"
        >
            {{
                form.processing
                    ? 'Packing…'
                    : packaging
                      ? `Pack in ${packaging.name}`
                      : 'Pack'
            }}
        </button>
    </form>
</template>

<style scoped>
/* Fills what's left of the order panel: fields at the top, the button at the bottom, and the
   cards in between take the rest (they scroll inside themselves). */
.pack-form {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 16px;
    min-height: 0;
    padding-top: 16px;
    border-top: 1px solid var(--color-border);
}
.details {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}
.label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
}
/* Two columns across the full width, not sized to their content: the packaging names are longer,
   so it gets the wider one. */
.fields {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
    gap: 16px;
    align-items: start;
}
.field-column {
    min-width: 0;
}
.weight-field {
    position: relative;
}
.weight-input,
.packaging-select {
    width: 100%;
    height: 48px;
}
.weight-input {
    padding: 0 36px 0 14px; /* room for the "g" on the right */
    font-size: 1.25rem;
    font-variant-numeric: tabular-nums;
}
.unit {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    color: var(--color-text-muted);
    font-weight: 600;
}
.pack-button {
    flex-shrink: 0;
    height: 48px;
    font-size: 1.0625rem;
}
.hint {
    margin-top: 6px;
    font-size: 0.875rem;
}
.packaging-select {
    font-weight: 600;
}
/* The recommendation, in the brand colour, in the open list only. Options are drawn by the
   browser: Chrome and Firefox on Windows show these colours; others fall back to the
   "(recommended)" text. */
.packaging-select option {
    background-color: var(--color-surface);
    color: var(--color-text);
    font-weight: 400;
}
.packaging-select option.is-recommended {
    background-color: var(--color-accent-soft);
    color: var(--color-accent);
    font-weight: 700;
}
.packaging-select option:disabled {
    color: var(--color-text-muted);
}
.danger {
    color: var(--color-danger);
}
.warning {
    margin-top: 6px;
    color: var(--color-danger);
    font-size: 0.875rem;
    font-weight: 600;
}
.form-error {
    font-size: 0.875rem;
    font-weight: 600;
}

@media (max-width: 640px) {
    .fields {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
