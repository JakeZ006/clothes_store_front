<script setup>
// Delivery details fields for the checkout. The form comes from the page's useForm, so the
// page can submit it and show its errors and progress elsewhere (e.g. by the Place order button).
const props = defineProps({
    form: { type: Object, required: true },
    // The <form> id, for a submit button outside it: <button form="...">.
    id: { type: String, required: true },
});

const emit = defineEmits(['submit']);

const COUNTRIES = [
    ['GB', 'United Kingdom'],
    ['IE', 'Ireland'],
    ['FR', 'France'],
    ['DE', 'Germany'],
    ['US', 'United States'],
];

// What the "Fill all" button puts in every field, so a demo order takes one click.
const DEMO_ADDRESS = {
    customer_name: 'John Doe',
    email: 'john@example.com',
    phone: '07700 900123',
    address_line_1: '1 Demo Street',
    address_line_2: 'Flat 2',
    city: 'Bristol',
    county: 'Avon',
    postcode: 'BS1 4DJ',
    country: 'GB',
};

// [field, label, input type, autocomplete, required]
const FIELDS = [
    ['customer_name', 'Full name', 'text', 'name', true],
    ['email', 'Email', 'email', 'email', true],
    ['phone', 'Phone', 'tel', 'tel', false],
    ['address_line_1', 'Address line 1', 'text', 'address-line1', true],
    ['address_line_2', 'Address line 2', 'text', 'address-line2', false],
    ['city', 'Town or city', 'text', 'address-level2', true],
    ['county', 'County', 'text', 'address-level1', false],
    ['postcode', 'Postcode', 'text', 'postal-code', true],
];

function fillAll() {
    Object.assign(props.form, DEMO_ADDRESS);
    props.form.clearErrors();
}
</script>

<template>
    <form
        :id="id"
        class="delivery panel"
        novalidate
        @submit.prevent="emit('submit')"
    >
        <div class="delivery-header">
            <h2 class="section-title delivery-heading">Delivery details</h2>
            <button
                type="button"
                class="btn btn-outline fill-all"
                @click="fillAll"
            >
                Fill all
            </button>
        </div>

        <div class="delivery-fields">
            <label
                v-for="[name, label, type, autocomplete, required] in FIELDS"
                :key="name"
                class="form-field delivery-field"
                :class="{ wide: name.startsWith('address') }"
            >
                <span class="form-label">
                    {{ label
                    }}<span v-if="!required" class="form-optional">
                        (optional)</span
                    >
                </span>
                <input
                    v-model="form[name]"
                    class="field form-input"
                    :type="type"
                    :name="name"
                    :autocomplete="autocomplete"
                    :required="required"
                    :aria-invalid="!!form.errors[name]"
                />
                <span v-if="form.errors[name]" class="form-error">{{
                    form.errors[name]
                }}</span>
            </label>

            <label class="form-field delivery-field">
                <span class="form-label">Country</span>
                <select
                    v-model="form.country"
                    class="field form-input select"
                    name="country"
                    autocomplete="country"
                >
                    <option
                        v-for="[code, countryName] in COUNTRIES"
                        :key="code"
                        :value="code"
                    >
                        {{ countryName }}
                    </option>
                </select>
                <span v-if="form.errors.country" class="form-error">{{
                    form.errors.country
                }}</span>
            </label>
        </div>
    </form>
</template>

<style scoped>
.delivery-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}
.delivery-heading {
    margin-bottom: 0;
}
.fill-all {
    height: 34px;
    padding: 0 14px;
    font-size: 0.875rem;
}
.delivery-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px 16px;
}
.delivery-field {
    gap: 4px;
}
.delivery-field.wide {
    grid-column: 1 / -1;
}

@media (max-width: 560px) {
    .delivery-fields {
        grid-template-columns: 1fr;
    }
}
</style>
