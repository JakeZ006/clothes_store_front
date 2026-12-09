<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import AddToCartButton from '@/components/AddToCartButton.vue';
import AppHeader from '@/components/AppHeader.vue';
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
            <div
                class="product-image"
                :style="{ backgroundColor: product.colour }"
            >
                <span class="badge size-badge">{{ product.size }}</span>
            </div>

            <div class="product-info">
                <p class="eyebrow manufacturer">
                    {{ product.manufacturer.name }}
                </p>
                <h1 class="name">{{ product.name }}</h1>
                <p class="price">£{{ product.price }}</p>

                <div class="buy">
                    <div class="stepper" role="group" aria-label="Quantity">
                        <button
                            type="button"
                            class="step"
                            aria-label="Decrease quantity"
                            :disabled="quantity <= 1"
                            @click="quantity--"
                        >
                            −
                        </button>
                        <span class="step-value" aria-live="polite">{{
                            quantity
                        }}</span>
                        <button
                            type="button"
                            class="step"
                            aria-label="Increase quantity"
                            :disabled="quantity >= 99"
                            @click="quantity++"
                        >
                            +
                        </button>
                    </div>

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
/* ---------- Breadcrumb ---------- */
.breadcrumb {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
.breadcrumb-current {
    color: var(--color-text);
    font-weight: 600;
}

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
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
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
    line-height: 1.2;
}
.price {
    font-size: 1.5rem;
    font-weight: 700;
}
/* Quantity selector and Add to cart button side by side. */
.buy {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 8px;
}
.stepper {
    display: inline-flex;
    align-items: center;
    height: 48px;
    border: 1px solid var(--color-border-strong);
    border-radius: var(--radius-control);
}
.step {
    width: 44px;
    height: 100%;
    font-size: 1.25rem;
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
    min-width: 32px;
    font-weight: 600;
    text-align: center;
}
.attributes {
    margin-top: 16px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    overflow: hidden;
}
.attribute {
    display: grid;
    grid-template-columns: 140px 1fr;
    padding: 12px 16px;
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
