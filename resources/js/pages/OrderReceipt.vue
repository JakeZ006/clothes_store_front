<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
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

const isZero = (amount) => Number(amount) === 0;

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
            <h1 class="heading">Thank you, {{ order.customer_name }}</h1>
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
                <h2 id="items-heading" class="section-heading">Items</h2>

                <ul class="lines">
                    <li v-for="item in order.items" :key="item.id" class="line">
                        <span
                            class="line-image"
                            :style="{ backgroundColor: item.colour }"
                            aria-hidden="true"
                        ></span>

                        <div class="line-info">
                            <p class="eyebrow">{{ item.manufacturer_name }}</p>
                            <Link
                                v-if="item.product_id"
                                :href="productRoutes.show.url(item.product_id)"
                                class="line-name accent-link"
                                >{{ item.product_name }}</Link
                            >
                            <p v-else class="line-name">
                                {{ item.product_name }}
                            </p>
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
                                · Size {{ item.size }} · {{ item.quantity }} ×
                                £{{ item.unit_price }}
                            </p>
                        </div>

                        <p class="line-total">£{{ item.line_total }}</p>
                    </li>
                </ul>
            </section>

            <aside class="side">
                <section class="card" aria-labelledby="summary-heading">
                    <h2 id="summary-heading" class="section-heading">
                        Summary
                    </h2>
                    <p class="summary-row">
                        <span>Items ({{ order.item_count }})</span>
                        <span>£{{ order.subtotal }}</span>
                    </p>
                    <p class="summary-row">
                        <span>Shipping</span>
                        <span>{{
                            isZero(order.shipping)
                                ? 'Free'
                                : `£${order.shipping}`
                        }}</span>
                    </p>
                    <p v-if="!isZero(order.discount)" class="summary-row">
                        <span>Discount</span>
                        <span>−£{{ order.discount }}</span>
                    </p>
                    <p class="summary-row summary-total">
                        <span>Total</span>
                        <span>£{{ order.total }}</span>
                    </p>
                    <p class="summary-note">
                        Proof of concept: no payment was taken.
                    </p>
                </section>

                <section class="card" aria-labelledby="address-heading">
                    <h2 id="address-heading" class="section-heading">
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
                        class="btn btn-primary"
                        >Continue shopping</Link
                    >
                    <button
                        type="button"
                        class="btn btn-outline"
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
.heading {
    font-size: 1.75rem;
    font-weight: 700;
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
.section-heading {
    margin-bottom: 12px;
    font-size: 1.125rem;
    font-weight: 700;
}
.lines {
    border-top: 1px solid var(--color-border);
}
.line {
    display: grid;
    grid-template-columns: 64px 1fr auto;
    align-items: center;
    column-gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid var(--color-border);
}
.line-image {
    aspect-ratio: 1;
    border: 1px solid var(--color-border-swatch);
    border-radius: var(--radius-control);
}
.line-info {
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
.line-total {
    font-weight: 700;
    text-align: right;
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
    padding: 20px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface-muted);
}
.card .section-heading {
    margin-bottom: 2px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
}
.summary-total {
    padding-top: 10px;
    border-top: 1px solid var(--color-border);
    font-size: 1.125rem;
    font-weight: 700;
}
.summary-note {
    font-size: 0.8125rem;
    color: var(--color-text-muted);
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
.actions .btn {
    justify-content: center;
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
