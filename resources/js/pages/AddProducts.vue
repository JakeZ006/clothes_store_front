<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import productRoutes from '@/routes/products';

const props = defineProps({
    manufacturers: { type: Array, required: true },
    materials: { type: Array, required: true },
    colours: { type: Array, required: true },
});

// Picked from the dropdown in "manufacturer" and "material": an existing id, or NEW to type a new name.
const NEW = 'new';

const form = useForm({
    name: '',
    colour: '',
    size: '',
    price: '',
    manufacturer: '',
    manufacturer_name: '',
    material: '',
    material_name: '',
});

// ---------- Live preview ----------

// Only real CSS colours tint the preview, so half-typed names like "nav" don't flash black.
const previewColour = computed(() => {
    const colour = form.colour.trim();

    return colour && CSS.supports('color', colour) ? colour : null;
});

// The name shown for a dropdown choice: the picked option, or the new name being typed.
function choiceName(choice, newName, options) {
    if (choice === NEW) {
        return newName.trim();
    }

    return options.find((option) => option.id === choice)?.name ?? '';
}

const manufacturerName = computed(() =>
    choiceName(form.manufacturer, form.manufacturer_name, props.manufacturers),
);
const materialName = computed(() =>
    choiceName(form.material, form.material_name, props.materials),
);
const previewPrice = computed(() =>
    form.price === '' || Number.isNaN(Number(form.price))
        ? '0.00'
        : Number(form.price).toFixed(2),
);

// The server takes either an existing id or a new name for each, never both.
function submit() {
    form.transform((data) => ({
        name: data.name,
        colour: data.colour,
        size: data.size,
        price: data.price,
        manufacturer_id:
            data.manufacturer === NEW ? null : data.manufacturer || null,
        manufacturer_name:
            data.manufacturer === NEW ? data.manufacturer_name : null,
        material_id: data.material === NEW ? null : data.material || null,
        material_name: data.material === NEW ? data.material_name : null,
    })).post(productRoutes.store.url());
}
</script>

<template>
    <Head title="Add product" />

    <AppHeader />

    <main class="page">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <Link :href="productRoutes.index.url()" class="accent-link"
                >All products</Link
            >
            <span class="breadcrumb-separator" aria-hidden="true">/</span>
            <span class="breadcrumb-current">Add product</span>
        </nav>

        <h1 class="title">Add product</h1>

        <div class="layout">
            <form class="product-form" novalidate @submit.prevent="submit">
                <label class="form-field">
                    <span class="form-label">Name</span>
                    <input
                        v-model="form.name"
                        class="field form-input"
                        type="text"
                        maxlength="255"
                        required
                    />
                    <span v-if="form.errors.name" class="form-error">{{
                        form.errors.name
                    }}</span>
                </label>

                <div class="form-row">
                    <label class="form-field">
                        <span class="form-label">Colour</span>
                        <span class="colour-input">
                            <span
                                v-if="previewColour"
                                class="swatch"
                                :style="{ backgroundColor: previewColour }"
                            ></span>
                            <input
                                v-model="form.colour"
                                class="field form-input"
                                type="text"
                                list="colour-options"
                                maxlength="255"
                                placeholder="e.g. navy"
                                required
                            />
                        </span>
                        <datalist id="colour-options">
                            <option
                                v-for="colour in colours"
                                :key="colour"
                                :value="colour"
                            />
                        </datalist>
                        <span v-if="form.errors.colour" class="form-error">{{
                            form.errors.colour
                        }}</span>
                    </label>

                    <label class="form-field">
                        <span class="form-label">Size</span>
                        <input
                            v-model="form.size"
                            class="field form-input"
                            type="text"
                            maxlength="255"
                            placeholder="e.g. M"
                            required
                        />
                        <span v-if="form.errors.size" class="form-error">{{
                            form.errors.size
                        }}</span>
                    </label>

                    <label class="form-field">
                        <span class="form-label">Price (£)</span>
                        <input
                            v-model="form.price"
                            class="field form-input"
                            type="number"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            required
                        />
                        <span v-if="form.errors.price" class="form-error">{{
                            form.errors.price
                        }}</span>
                    </label>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label class="form-label" for="manufacturer"
                            >Manufacturer</label
                        >
                        <select
                            id="manufacturer"
                            v-model="form.manufacturer"
                            class="field form-input form-select"
                            required
                        >
                            <option value="" disabled>
                                Choose a manufacturer
                            </option>
                            <option
                                v-for="manufacturer in manufacturers"
                                :key="manufacturer.id"
                                :value="manufacturer.id"
                            >
                                {{ manufacturer.name }}
                            </option>
                            <option :value="NEW">
                                + Add new manufacturer…
                            </option>
                        </select>
                        <input
                            v-if="form.manufacturer === NEW"
                            v-model="form.manufacturer_name"
                            v-focus
                            class="field form-input"
                            type="text"
                            maxlength="255"
                            placeholder="New manufacturer name"
                            aria-label="New manufacturer name"
                        />
                        <span
                            v-if="
                                form.errors.manufacturer_id ||
                                form.errors.manufacturer_name
                            "
                            class="form-error"
                        >
                            {{
                                form.errors.manufacturer_id ||
                                form.errors.manufacturer_name
                            }}
                        </span>
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="material"
                            >Material</label
                        >
                        <select
                            id="material"
                            v-model="form.material"
                            class="field form-input form-select"
                            required
                        >
                            <option value="" disabled>Choose a material</option>
                            <option
                                v-for="material in materials"
                                :key="material.id"
                                :value="material.id"
                            >
                                {{ material.name }}
                            </option>
                            <option :value="NEW">+ Add new material…</option>
                        </select>
                        <input
                            v-if="form.material === NEW"
                            v-model="form.material_name"
                            v-focus
                            class="field form-input"
                            type="text"
                            maxlength="255"
                            placeholder="New material name"
                            aria-label="New material name"
                        />
                        <span
                            v-if="
                                form.errors.material_id ||
                                form.errors.material_name
                            "
                            class="form-error"
                        >
                            {{
                                form.errors.material_id ||
                                form.errors.material_name
                            }}
                        </span>
                    </div>
                </div>

                <div class="form-actions">
                    <button
                        class="btn btn-accent"
                        type="submit"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Saving…' : 'Add product' }}
                    </button>
                    <Link
                        :href="productRoutes.index.url()"
                        class="btn btn-outline"
                        >Cancel</Link
                    >
                </div>
            </form>

            <!-- How the product will look in the shop, updating as you type. -->
            <aside class="preview" aria-label="Preview">
                <p class="preview-heading">Preview</p>
                <article class="preview-card">
                    <div
                        class="preview-image"
                        :class="{ empty: !previewColour }"
                        :style="{ backgroundColor: previewColour ?? undefined }"
                    >
                        <span v-if="!previewColour" class="preview-hint">
                            Choose a colour
                        </span>
                        <span v-if="form.size.trim()" class="badge">{{
                            form.size
                        }}</span>
                    </div>

                    <div class="preview-info">
                        <p class="eyebrow">
                            {{ manufacturerName || 'Manufacturer' }}
                        </p>
                        <h2
                            class="preview-name"
                            :class="{ placeholder: !form.name.trim() }"
                        >
                            {{ form.name.trim() || 'Product name' }}
                        </h2>
                        <div class="preview-details">
                            <span class="colour-label">
                                <span
                                    v-if="previewColour"
                                    class="swatch"
                                    :style="{ backgroundColor: previewColour }"
                                ></span>
                                {{ previewColour ?? 'Colour' }}
                            </span>
                            <span aria-hidden="true">·</span>
                            <span>{{ materialName || 'Material' }}</span>
                        </div>
                        <p class="preview-price">£{{ previewPrice }}</p>
                    </div>
                </article>
            </aside>
        </div>
    </main>
</template>

<style scoped>
.breadcrumb {
    display: flex;
    gap: 8px;
    margin-bottom: 16px;
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
.breadcrumb-current {
    color: var(--color-text);
}
.title {
    margin-bottom: 20px;
    font-size: 1.75rem;
    font-weight: 700;
}
/* Form on the left, preview on the right; the preview drops below on narrow screens. */
.layout {
    display: grid;
    grid-template-columns: minmax(0, 720px) 280px;
    align-items: start;
    gap: 24px;
}
.product-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 24px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface-muted);
}
.form-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
}
.form-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
/* Only fields side by side in a row share its width (in the column layout, flex-basis would set height). */
.form-row > .form-field {
    flex: 1 1 180px;
}
.form-label {
    font-size: 0.875rem;
    font-weight: 600;
}
.form-input {
    width: 100%;
    padding: 0 12px;
    background-color: var(--color-surface);
}
/* Same custom arrow as the product filters. */
.form-select {
    padding-right: 36px;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23888' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 16px;
    cursor: pointer;
}
/* Swatch preview sits inside the colour input. */
.colour-input {
    position: relative;
    display: flex;
    align-items: center;
}
.colour-input .swatch {
    position: absolute;
    left: 12px;
}
.colour-input .swatch + .form-input {
    padding-left: 32px;
}
.form-error {
    font-size: 0.8125rem;
    color: var(--color-danger);
}
.form-actions {
    display: flex;
    gap: 8px;
}
.form-actions .btn:disabled {
    opacity: 0.6;
    cursor: wait;
}

/* ---------- Preview ---------- */
/* Stays in view while scrolling the form; the top offset clears the sticky navbar. */
.preview {
    position: sticky;
    top: 88px;
}
.preview-heading {
    margin-bottom: 8px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-muted);
}
/* Matches ProductCard on the product list. */
.preview-card {
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
}
.preview-image {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 1;
    border-bottom: 1px solid var(--color-border);
    transition: background-color 0.3s ease;
}
/* No colour yet: a dashed placeholder instead. */
.preview-image.empty {
    background-color: var(--color-surface-muted);
    background-image: repeating-linear-gradient(
        45deg,
        transparent 0 10px,
        var(--color-surface-hover) 10px 20px
    );
}
.preview-hint {
    font-size: 0.875rem;
    color: var(--color-text-subtle);
}
.preview-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 12px 14px 14px;
}
.preview-name {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: anywhere;
}
.preview-name.placeholder {
    color: var(--color-text-subtle);
}
.preview-details {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
.preview-price {
    margin-top: 8px;
    font-size: 1.125rem;
    font-weight: 700;
}

@media (max-width: 900px) {
    .layout {
        grid-template-columns: minmax(0, 1fr);
    }
    .preview {
        position: static;
        max-width: 280px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .preview-image {
        transition: none;
    }
}
</style>
