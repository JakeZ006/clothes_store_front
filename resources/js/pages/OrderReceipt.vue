<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import OrderLines from '@/components/orders/OrderLines.vue';
import OrderSummary from '@/components/orders/OrderSummary.vue';
import productRoutes from '@/routes/products';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
});

const placedAt = computed(() =>
    new Date(props.order.placed_at).toLocaleString('en-GB', {
        dateStyle: 'long',
        timeStyle: 'short',
    }),
);

const countryName = computed(
    () =>
        new Intl.DisplayNames(['en-GB'], { type: 'region' }).of(
            props.order.country,
        ) ?? props.order.country,
);

// Address lines that have a value, in label order.
const addressLines = computed(() =>
    [
        props.order.address_line_1,
        props.order.address_line_2,
        props.order.city,
        props.order.county,
        props.order.postcode,
        countryName.value,
    ].filter(Boolean),
);

// The product may have been deleted since, leaving the line without a link.
const lines = computed(() =>
    props.order.items.map((item) => ({
        key: item.id,
        href: item.product_id ? productRoutes.show.url(item.product_id) : null,
        manufacturer: item.manufacturer_name,
        name: item.product_name,
        colour: item.colour,
        size: item.size,
        detail: `${item.quantity} × £${item.unit_price}`,
        total: item.line_total,
        item,
    })),
);

function print() {
    window.print();
}
</script>

<template>
    <Head :title="`Receipt ${order.reference}`" />
    <AppHeader />

    <main class="page receipt">
        <header class="receipt-header">
            <div class="confirmed-icon" aria-hidden="true">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="m5 12.5 4.5 4.5L19 7.5" />
                </svg>
            </div>
            <h1 class="page-title">Thank you, {{ order.customer_name }}</h1>
            <p class="subheading">
                Your order has been placed. A copy of this receipt is below.
            </p>

            <dl class="order-meta">
                <div>
                    <dt>Order reference</dt>
                    <dd class="reference">{{ order.reference }}</dd>
                </div>
                <div>
                    <dt>Placed</dt>
                    <dd>{{ placedAt }}</dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd>{{ order.email }}</dd>
                </div>
            </dl>
        </header>

        <div class="receipt-body">
            <section class="items" aria-labelledby="items-heading">
                <h2 id="items-heading" class="section-title">Items</h2>
                <OrderLines :lines="lines" />
            </section>

            <aside class="side">
                <OrderSummary
                    heading="Summary"
                    :items-label="`Items (${order.item_count})`"
                    :items-value="`£${order.subtotal}`"
                    :total="order.total"
                    note="Proof of concept: no payment was taken."
                />

                <section
                    class="card panel panel-muted"
                    aria-labelledby="address-heading"
                >
                    <h2 id="address-heading" class="section-title">
                        Delivering to
                    </h2>
                    <address class="address">
                        <strong>{{ order.customer_name }}</strong>
                        <span v-for="line in addressLines" :key="line">{{
                            line
                        }}</span>
                        <span v-if="order.phone" class="address-phone">{{
                            order.phone
                        }}</span>
                    </address>
                </section>

                <div class="actions">
                    <Link
                        :href="productRoutes.index.url()"
                        class="btn btn-primary btn-block"
                        >Continue shopping</Link
                    >
                    <button
                        type="button"
                        class="btn btn-outline btn-block"
                        @click="print"
                    >
                        Print receipt
                    </button>
                </div>
            </aside>
        </div>
    </main>
</template>

<style scoped>
.receipt-header {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    margin-bottom: 32px;
    text-align: center;
}
.confirmed-icon {
    display: grid;
    place-items: center;
    width: 48px;
    height: 48px;
    border-radius: var(--radius-pill);
    background-color: var(--color-success);
    color: var(--color-on-accent);
}
.confirmed-icon svg {
    width: 26px;
    height: 26px;
}
.subheading {
    color: var(--color-text-secondary);
}
.order-meta {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 12px 32px;
    margin-top: 12px;
    font-size: 0.875rem;
}
.order-meta dt {
    color: var(--color-text-muted);
}
.order-meta dd {
    font-weight: 600;
}
.reference {
    font-family: ui-monospace, monospace;
}

/* Items on the left, summary and address on the right; stacked on narrow screens. */
.receipt-body {
    display: grid;
    grid-template-columns: 1fr 320px;
    align-items: start;
    gap: 32px;
}
.side {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.card {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.card .section-title {
    margin-bottom: 2px;
}
.address {
    display: flex;
    flex-direction: column;
    font-style: normal;
    line-height: 1.5;
}
.address-phone {
    margin-top: 6px;
    color: var(--color-text-secondary);
}
.actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

@media (max-width: 800px) {
    .receipt-body {
        grid-template-columns: 1fr;
    }
}

/* Printing: just the receipt, no navigation or buttons. */
@media print {
    :global(.navbar) {
        display: none;
    }
    .actions {
        display: none;
    }
    .receipt-body {
        grid-template-columns: 1fr 260px;
    }
}
</style>
