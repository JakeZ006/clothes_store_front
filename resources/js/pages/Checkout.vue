<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import DeliveryForm from '@/components/orders/DeliveryForm.vue';
import OrderLines from '@/components/orders/OrderLines.vue';
import OrderSummary from '@/components/orders/OrderSummary.vue';
import QuantityStepper from '@/components/QuantityStepper.vue';
import cartRoutes from '@/routes/cart';
import orderRoutes from '@/routes/orders';
import productRoutes from '@/routes/products';

const page = usePage();
const cart = computed(() => page.props.cart);

const lines = computed(() =>
    cart.value.items.map((item) => ({
        key: item.id,
        href: productRoutes.show.url(item.id),
        manufacturer: item.manufacturer,
        name: item.name,
        colour: item.colour,
        size: item.size,
        detail: `£${item.price} each`,
        total: item.line_total,
        item,
    })),
);

// Delivery details. Proof of concept: no payment is taken, the order is just saved.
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
        <h1 class="page-title heading">Checkout</h1>

        <div v-if="!cart.count" class="empty-state empty">
            <p>Your cart is empty.</p>
            <Link :href="productRoutes.index.url()" class="btn btn-primary"
                >Browse products</Link
            >
        </div>

        <div v-else class="checkout">
            <div class="checkout-main">
                <OrderLines :lines="lines" link-images>
                    <template #quantity="{ item }">
                        <QuantityStepper
                            :model-value="item.quantity"
                            :label="`Quantity of ${item.name}`"
                            :min="0"
                            size="small"
                            @update:model-value="setQuantity(item, $event)"
                        />
                    </template>
                    <template #actions="{ item }">
                        <button
                            type="button"
                            class="remove"
                            @click="remove(item)"
                        >
                            Remove
                        </button>
                    </template>
                </OrderLines>

                <DeliveryForm
                    id="delivery-form"
                    :form="form"
                    @submit="placeOrder"
                />
            </div>

            <OrderSummary
                as="aside"
                class="checkout-summary"
                heading="Order summary"
                items-label="Items"
                :items-value="cart.count"
                :total="cart.total"
                note="Proof of concept: no payment is taken."
            >
                <p v-if="form.errors.cart" class="form-error">
                    {{ form.errors.cart }}
                </p>
                <button
                    type="submit"
                    form="delivery-form"
                    class="btn btn-accent btn-block"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Placing order…' : 'Place order' }}
                </button>
            </OrderSummary>
        </div>
    </main>
</template>

<style scoped>
.heading {
    margin-bottom: 24px;
}
.empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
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
.checkout-summary {
    position: sticky;
    top: 88px;
}

.remove {
    font-size: 0.8125rem;
    color: var(--color-text-muted);
    text-decoration: underline;
    cursor: pointer;
}
.remove:hover {
    color: var(--color-accent);
}

@media (max-width: 800px) {
    .checkout {
        grid-template-columns: 1fr;
    }
    .checkout-summary {
        position: static;
    }
}
</style>
