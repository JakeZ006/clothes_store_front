<script setup>
import { usePage, Link } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import ProductCard from '@/components/ProductCard.vue';
import ProductFilters from '@/components/ProductFilters.vue';

const page = usePage()
const products = usePage().props.products
const manufacturers = usePage().props.manufacturers
const materials = usePage().props.materials
const colours = usePage().props.colours
const maxPrice = usePage().props.maxPrice
const filters = usePage().props.filters
</script>

<template>
    <AppHeader />

    <main class="page">
        <div class="list-heading">
            <div class="heading-row">
                <h1 class="title">All products</h1>
                <p class="count">{{ products.length }} products</p>
            </div>

            <ProductFilters :manufacturers="manufacturers" :materials="materials" :colours="colours"
                :max-price="maxPrice" :filters="filters" />
        </div>

        <div v-if="!products.length" class="empty">
            <p class="empty-title">No products match these filters</p>
            <p>Try changing the filters, or <Link href="/products" class="empty-link">show all products</Link>.</p>
        </div>

        <div v-else class="list-grid">
            <ProductCard v-for="product in products" :key="product.id" :product="product" />
        </div>
    </main>
</template>

<style scoped>
/* ---------- Page heading ---------- */
.list-heading {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 20px;
}
.heading-row {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 16px;
}
.title {
    font-size: 1.5rem;
    font-weight: 600;
}
.count {
    color: var(--color-text-muted);
}

/* ---------- No results ---------- */
.empty {
    padding: 64px 16px;
    text-align: center;
    color: var(--color-text-muted);
}
.empty-title {
    margin-bottom: 4px;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--color-text);
}
.empty-link {
    text-decoration: underline;
}

/* ---------- Product grid ---------- */
.list-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
}
</style>
