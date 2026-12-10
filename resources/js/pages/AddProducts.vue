<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import PickOrAddField, { NEW } from '@/components/products/PickOrAddField.vue';
import ProductPreview from '@/components/products/ProductPreview.vue';
import productRoutes from '@/routes/products';

const props = defineProps({
    manufacturers: { type: Array, required: true },
    materials: { type: Array, required: true },
    colours: { type: Array, required: true },
});

// "manufacturer" and "material" hold the id picked from the dropdown, or NEW to type a new name.
const form = useForm({
    name: '',
    colour: '',
    size: '',
    price: '',
    weight: '',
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

// The server takes either an existing id or a new name for each, never both.
function submit() {
    form.transform((data) => ({
        name: data.name,
        colour: data.colour,
        size: data.size,
        price: data.price,
        weight: data.weight,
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

        <h1 class="page-title">Add product</h1>

        <div class="layout">
            <form
                class="panel panel-muted product-form"
                novalidate
                @submit.prevent="submit"
            >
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

                    <label class="form-field">
                        <span class="form-label">Weight (g)</span>
                        <input
                            v-model="form.weight"
                            class="field form-input"
                            type="number"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            placeholder="e.g. 350"
                            required
                        />
                        <span v-if="form.errors.weight" class="form-error">{{
                            form.errors.weight
                        }}</span>
                    </label>
                </div>

                <div class="form-row">
                    <PickOrAddField
                        id="manufacturer"
                        v-model="form.manufacturer"
                        v-model:new-name="form.manufacturer_name"
                        label="Manufacturer"
                        noun="manufacturer"
                        :options="manufacturers"
                        :error="
                            form.errors.manufacturer_id ||
                            form.errors.manufacturer_name
                        "
                    />

                    <PickOrAddField
                        id="material"
                        v-model="form.material"
                        v-model:new-name="form.material_name"
                        label="Material"
                        noun="material"
                        :options="materials"
                        :error="
                            form.errors.material_id || form.errors.material_name
                        "
                    />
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

            <ProductPreview
                :name="form.name"
                :size="form.size"
                :colour="previewColour"
                :manufacturer="manufacturerName"
                :material="materialName"
                :price="form.price"
            />
        </div>
    </main>
</template>

<style scoped>
.page-title {
    margin-bottom: 20px;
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
}
.form-row {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
}
/* Only fields side by side in a row share its width (in the column layout, flex-basis would set height). */
.form-row > .form-field {
    flex: 1 1 180px;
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
.form-actions {
    display: flex;
    gap: 8px;
}
.form-actions .btn:disabled {
    opacity: 0.6;
    cursor: wait;
}

@media (max-width: 900px) {
    .layout {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
