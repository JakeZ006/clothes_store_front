<script setup>
import { Link } from '@inertiajs/vue3';
import AddToCartButton from '@/components/AddToCartButton.vue';
import GarmentArt from '@/components/products/GarmentArt.vue';
import StockLabel from '@/components/StockLabel.vue';
import productRoutes from '@/routes/products';

defineProps({
    product: { type: Object, required: true },
});
</script>

<template>
    <article class="item-box">
        <Link :href="productRoutes.show.url(product.id)" class="item-link">
            <div class="item-image">
                <GarmentArt
                    class="item-art"
                    :name="product.name"
                    :colour="product.colour"
                />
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
                <StockLabel :quantity="product.available_quantity" />
            </div>
        </Link>

        <div class="card-bottom">
            <p class="price numeric">£{{ product.price }}</p>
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
    box-shadow: var(--shadow-card);
    transition:
        box-shadow 0.25s,
        border-color 0.25s,
        transform 0.25s;
}
.item-box:hover {
    border-color: var(--color-border-strong);
    box-shadow: var(--shadow-card-hover);
    transform: translateY(-3px);
}
.item-link {
    display: flex;
    flex: 1;
    flex-direction: column;
}
.item-image {
    position: relative;
    aspect-ratio: 1;
    overflow: hidden;
    border-bottom: 1px solid var(--color-border);
}
/* The drawing eases in slightly on hover, rather than the whole card jumping. */
.item-art {
    transition: transform 0.35s ease;
}
.item-box:hover .item-art {
    transform: scale(1.04);
}
.item-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 14px 16px 0;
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
    padding: 14px 16px 16px;
}
.price {
    font-size: 1.125rem;
    font-weight: 700;
    letter-spacing: -0.01em;
}
</style>
