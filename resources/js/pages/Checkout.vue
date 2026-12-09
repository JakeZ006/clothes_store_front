<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import cartRoutes from '@/routes/cart';
import orderRoutes from '@/routes/orders';
import productRoutes from '@/routes/products';

const page = usePage();
const cart = computed(() => page.props.cart);

// Delivery details. Proof of concept: no payment is taken, the order is just saved.
const COUNTRIES = [
    ['GB', 'United Kingdom'],
    ['IE', 'Ireland'],
    ['FR', 'France'],
    ['DE', 'Germany'],
    ['US', 'United States'],
];

// What the "Fill all" button puts in every field, so a demo order takes one click.
const DEMO_ADDRESS = {
    customer_name: 'Alex Example',
    email: 'alex@example.com',
    phone: '07700 900123',
    address_line_1: '1 Demo Street',
    address_line_2: 'Flat 2',
    city: 'Bristol',
    county: 'Avon',
    postcode: 'BS1 4DJ',
    country: 'GB',
};

const form = useForm({
    customer_name: '',
    email: '',
    phone: '',
    address_line_1: '',
    address_line_2: '',
    city: '',
    county: '',
    postcode: '',
    country: 'GB',
});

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
    Object.assign(form, DEMO_ADDRESS);
    form.clearErrors();
}

function placeOrder() {
    form.post(orderRoutes.store.url());
}

const options = { preserveScroll: true };

function setQuantity(item, quantity) {
    if (quantity < 1) {
        return remove(item);
    }

    router.patch(cartRoutes.update.url(item.id), { quantity }, options);
}

function remove(item) {
    router.delete(cartRoutes.destroy.url(item.id), options);
}
</script>

<template>
    <Head title="Checkout" />
    <AppHeader />

    <main class="page">
        <h1 class="heading">Checkout</h1>

        <div v-if="!cart.count" class="empty">
            <p>Your cart is empty.</p>
            <Link :href="productRoutes.index.url()" class="btn btn-primary"
                >Browse products</Link
            >
        </div>

        <div v-else class="checkout">
            <div class="checkout-main">
                <ul class="lines">
                    <li v-for="item in cart.items" :key="item.id" class="line">
                        <Link
                            :href="productRoutes.show.url(item.id)"
                            class="line-image"
                            :style="{ backgroundColor: item.colour }"
                        >
                            <span class="sr-only">{{ item.name }}</span>
                        </Link>

                        <div class="line-info">
                            <p class="eyebrow">{{ item.manufacturer }}</p>
                            <Link
                                :href="productRoutes.show.url(item.id)"
                                class="line-name accent-link"
                                >{{ item.name }}</Link
                            >
                            <p class="line-meta">
                                <span class="colour-label">
                                    <span
                                        class="swatch"
                                        :style="{
                                            backgroundColor: item.colour,
                                        }"
                                    ></span>
                                    {{ item.colour }}
                                </span>
                                · Size {{ item.size }} · £{{ item.price }} each
                            </p>
                        </div>

                        <div
                            class="stepper"
                            role="group"
                            :aria-label="`Quantity of ${item.name}`"
                        >
                            <button
                                type="button"
                                class="step"
                                aria-label="Decrease quantity"
                                @click="setQuantity(item, item.quantity - 1)"
                            >
                                −
                            </button>
                            <span class="step-value">{{ item.quantity }}</span>
                            <button
                                type="button"
                                class="step"
                                aria-label="Increase quantity"
                                :disabled="item.quantity >= 99"
                                @click="setQuantity(item, item.quantity + 1)"
                            >
                                +
                            </button>
                        </div>

                        <p class="line-total">£{{ item.line_total }}</p>

                        <button
                            type="button"
                            class="remove"
                            @click="remove(item)"
                        >
                            Remove
                        </button>
                    </li>
                </ul>

                <form
                    id="delivery-form"
                    class="delivery"
                    novalidate
                    @submit.prevent="placeOrder"
                >
                    <div class="delivery-header">
                        <h2 class="delivery-heading">Delivery details</h2>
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
                            v-for="[
                                name,
                                label,
                                type,
                                autocomplete,
                                required,
                            ] in FIELDS"
                            :key="name"
                            class="delivery-field"
                            :class="{ wide: name.startsWith('address') }"
                        >
                            <span class="field-label">
                                {{ label
                                }}<span v-if="!required" class="optional">
                                    (optional)</span
                                >
                            </span>
                            <input
                                v-model="form[name]"
                                class="field"
                                :type="type"
                                :name="name"
                                :autocomplete="autocomplete"
                                :required="required"
                                :aria-invalid="!!form.errors[name]"
                            />
                            <span
                                v-if="form.errors[name]"
                                class="field-error"
                                >{{ form.errors[name] }}</span
                            >
                        </label>

                        <label class="delivery-field">
                            <span class="field-label">Country</span>
                            <select
                                v-model="form.country"
                                class="field"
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
                            <span
                                v-if="form.errors.country"
                                class="field-error"
                                >{{ form.errors.country }}</span
                            >
                        </label>
                    </div>
                </form>
            </div>

            <aside class="summary">
                <h2 class="summary-heading">Order summary</h2>
                <p class="summary-row">
                    <span>Items</span>
                    <span>{{ cart.count }}</span>
                </p>
                <p class="summary-row summary-total">
                    <span>Total</span>
                    <span>£{{ cart.total }}</span>
                </p>
                <p v-if="form.errors.cart" class="field-error">
                    {{ form.errors.cart }}
                </p>
                <button
                    type="submit"
                    form="delivery-form"
                    class="btn btn-accent place-order"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Placing order…' : 'Place order' }}
                </button>
                <p class="summary-note">
                    Proof of concept: no payment is taken.
                </p>
            </aside>
        </div>
    </main>
</template>

<style scoped>
.heading {
    margin-bottom: 24px;
    font-size: 1.75rem;
    font-weight: 700;
}
.empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    padding: 64px 0;
    color: var(--color-text-muted);
}

/* Items on the left, summary on the right; stacked on narrow screens. */
.checkout {
    display: grid;
    grid-template-columns: 1fr 320px;
    align-items: start;
    gap: 32px;
}
.checkout-main {
    display: flex;
    flex-direction: column;
    gap: 32px;
    min-width: 0;
}

/* ---------- Delivery details ---------- */
.delivery {
    padding: 20px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
}
.delivery-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 16px;
}
.delivery-heading {
    font-size: 1.125rem;
    font-weight: 700;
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
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.delivery-field.wide {
    grid-column: 1 / -1;
}
.delivery-field .field {
    padding: 0 12px;
    background-color: var(--color-surface);
}
.field-label {
    font-size: 0.875rem;
    font-weight: 600;
}
.optional {
    font-weight: 400;
    color: var(--color-text-muted);
}
.field-error {
    font-size: 0.8125rem;
    color: var(--color-danger);
}
.delivery-field .field[aria-invalid='true'] {
    border-color: var(--color-danger);
}

.lines {
    display: flex;
    flex-direction: column;
    border-top: 1px solid var(--color-border);
}
.line {
    display: grid;
    grid-template-columns: 80px 1fr auto auto;
    grid-template-areas:
        'image info stepper total'
        'image info remove  remove';
    align-items: center;
    column-gap: 16px;
    padding: 16px 0;
    border-bottom: 1px solid var(--color-border);
}
.line-image {
    grid-area: image;
    aspect-ratio: 1;
    border: 1px solid var(--color-border-swatch);
    border-radius: var(--radius-control);
}
.line-info {
    grid-area: info;
    min-width: 0;
}
.line-name {
    font-weight: 600;
}
.line-meta {
    margin-top: 2px;
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
.stepper {
    grid-area: stepper;
    display: inline-flex;
    align-items: center;
    border: 1px solid var(--color-border-strong);
    border-radius: var(--radius-control);
}
.step {
    width: 32px;
    height: 32px;
    font-size: 1.125rem;
    cursor: pointer;
}
.step:hover:not(:disabled) {
    background-color: var(--color-surface-hover);
}
.step:disabled {
    color: var(--color-text-subtle);
    cursor: not-allowed;
}
.step-value {
    min-width: 28px;
    font-weight: 600;
    text-align: center;
}
.line-total {
    grid-area: total;
    min-width: 72px;
    font-weight: 700;
    text-align: right;
}
.remove {
    grid-area: remove;
    justify-self: end;
    font-size: 0.8125rem;
    color: var(--color-text-muted);
    text-decoration: underline;
    cursor: pointer;
}
.remove:hover {
    color: var(--color-accent);
}
.summary {
    position: sticky;
    top: 88px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 20px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface-muted);
}
.summary-heading {
    font-size: 1.125rem;
    font-weight: 700;
}
.summary-row {
    display: flex;
    justify-content: space-between;
}
.summary-total {
    padding-top: 12px;
    border-top: 1px solid var(--color-border);
    font-size: 1.125rem;
    font-weight: 700;
}
.place-order {
    justify-content: center;
}
.place-order:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.summary-note {
    font-size: 0.8125rem;
    color: var(--color-text-muted);
    text-align: center;
}

@media (max-width: 800px) {
    .checkout {
        grid-template-columns: 1fr;
    }
    .summary {
        position: static;
    }
}
@media (max-width: 560px) {
    .delivery-fields {
        grid-template-columns: 1fr;
    }
}
</style>
