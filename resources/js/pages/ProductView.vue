<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import AddToCartButton from '@/components/AddToCartButton.vue';
import AppHeader from '@/components/AppHeader.vue';
import GarmentArt from '@/components/products/GarmentArt.vue';
import QuantityStepper from '@/components/QuantityStepper.vue';
import StockLabel from '@/components/StockLabel.vue';
import productRoutes from '@/routes/products';

defineProps({
    product: {
        type: Object,
        required: true,
    },
});

// How many to add; the server rejects anything outside 1–99.
const quantity = ref(1);
</script>

<template>
    <Head :title="product.name" />

    <AppHeader />

    <main class="page">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <Link :href="productRoutes.index.url()" class="accent-link"
                >All products</Link
            >
            <span class="breadcrumb-separator" aria-hidden="true">/</span>
            <span class="breadcrumb-current">{{ product.name }}</span>
        </nav>

        <article class="product">
            <div class="product-image">
                <GarmentArt :name="product.name" :colour="product.colour" />
                <span class="badge size-badge">{{ product.size }}</span>
            </div>

            <div class="product-info">
                <p class="eyebrow manufacturer">
                    {{ product.manufacturer.name }}
                </p>
                <h1 class="name">{{ product.name }}</h1>
                <p class="price numeric">£{{ product.price }}</p>
                <StockLabel :quantity="product.available_quantity" />

                <div class="buy">
                    <QuantityStepper v-model="quantity" size="large" />

                    <AddToCartButton
                        :product-id="product.id"
                        :quantity="quantity"
                        large
                    />
                </div>

                <dl class="attributes">
                    <div class="attribute">
                        <dt>Colour</dt>
                        <dd class="colour-label colour">
                            <span
                                class="swatch"
                                :style="{ backgroundColor: product.colour }"
                            ></span>
                            {{ product.colour }}
                        </dd>
                    </div>
                    <div class="attribute">
                        <dt>Size</dt>
                        <dd>{{ product.size }}</dd>
                    </div>
                    <div class="attribute">
                        <dt>Material</dt>
                        <dd>{{ product.material.name }}</dd>
                    </div>
                    <div class="attribute">
                        <dt>Manufacturer</dt>
                        <dd>{{ product.manufacturer.name }}</dd>
                    </div>
                </dl>

                <Link
                    :href="productRoutes.index.url()"
                    class="btn btn-outline back-button"
                    >&larr; Back to all products</Link
                >
            </div>
        </article>
    </main>
</template>

<style scoped>
/* ---------- Product ---------- */
.product {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    gap: 32px;
    align-items: start;
}
.product-image {
    position: relative;
    aspect-ratio: 1;
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-sm);
}
/* Larger versions of the shared badge, label and swatch for this page. */
.size-badge {
    top: 14px;
    right: 14px;
    min-width: 40px;
    padding: 4px 12px;
    font-size: 0.875rem;
}
.manufacturer {
    font-size: 0.875rem;
}
.colour {
    gap: 8px;
}
.colour .swatch {
    width: 14px;
    height: 14px;
}
.product-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.name {
    font-size: 2rem;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.025em;
}
.price {
    margin: 4px 0;
    font-size: 1.625rem;
    font-weight: 600;
    letter-spacing: -0.01em;
}
/* Quantity selector and Add to cart button side by side. */
.buy {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
}
.attributes {
    margin-top: 16px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    overflow: hidden;
    background-color: var(--color-surface);
    box-shadow: var(--shadow-xs);
}
.attribute {
    display: grid;
    grid-template-columns: 140px 1fr;
    padding: 12px 16px;
    font-size: 0.9375rem;
}
.attribute + .attribute {
    border-top: 1px solid var(--color-border);
}
.attribute dt {
    color: var(--color-text-muted);
}
.attribute dd {
    font-weight: 600;
}
.back-button {
    align-self: flex-start;
    margin-top: 16px;
}

/* ---------- Small screens ---------- */
@media (max-width: 768px) {
    .product {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
@media (max-width: 640px) {
    .name {
        font-size: 1.5rem;
    }
}
</style>
