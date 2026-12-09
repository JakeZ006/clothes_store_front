<script setup>
import { Link } from '@inertiajs/vue3';
import AddToCartButton from '@/components/AddToCartButton.vue';
import productRoutes from '@/routes/products';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <article class="item-box">
        <Link :href="productRoutes.show.url(product.id)" class="item-link">
            <div
                class="item-image"
                :style="{ backgroundColor: product.colour }"
            >
                <span class="badge">{{ product.size }}</span>
            </div>

            <div class="item-info">
                <p class="eyebrow">{{ product.manufacturer.name }}</p>
                <h2 class="name">{{ product.name }}</h2>

                <div class="details">
                    <span class="colour-label">
                        <span
                            class="swatch"
                            :style="{ backgroundColor: product.colour }"
                        ></span>
                        {{ product.colour }}
                    </span>
                    <span class="separator" aria-hidden="true">·</span>
                    <span>{{ product.material.name }}</span>
                </div>
            </div>
        </Link>

        <div class="card-bottom">
            <p class="price">£{{ product.price }}</p>
            <AddToCartButton :product-id="product.id" />
        </div>
    </article>
</template>

<style scoped>
.item-box {
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    transition:
        box-shadow 0.15s,
        transform 0.15s;
}
.item-box:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-card-hover);
}
.item-link {
    display: flex;
    flex: 1;
    flex-direction: column;
}
.item-image {
    position: relative;
    aspect-ratio: 1;
    border-bottom: 1px solid var(--color-border);
}
.item-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 12px 14px 0;
}
.name {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.3;
    transition: color 0.15s;
}
.item-link:hover .name {
    color: var(--color-accent);
}
.details {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
.card-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 12px 14px 14px;
}
.price {
    font-size: 1.125rem;
    font-weight: 700;
}
</style>
