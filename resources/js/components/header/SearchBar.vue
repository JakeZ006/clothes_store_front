<script setup>
import productRoutes from '@/routes/products';
</script>

<template>
    <!-- A plain GET form to the product list, so search works without JavaScript too. -->
    <form
        class="search"
        :action="productRoutes.index.url()"
        method="get"
        role="search"
    >
        <svg
            class="search-icon"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            aria-hidden="true"
        >
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </svg>
        <input
            class="field search-input"
            type="search"
            name="search"
            placeholder="Search products, brands, materials…"
            aria-label="Search products"
        />
        <button class="btn btn-outline search-button" type="submit">
            Search
        </button>
    </form>
</template>

<style scoped>
.search {
    position: relative;
    display: flex;
    align-items: center;
}
.search-icon {
    position: absolute;
    left: 12px;
    width: 18px;
    height: 18px;
    color: var(--color-text-subtle);
    pointer-events: none;
}
/* Input and button join into one bar. */
.search-input {
    flex: 1;
    min-width: 0;
    padding: 0 12px 0 40px;
    border-right: none;
    border-radius: var(--radius-pill) 0 0 var(--radius-pill);
    background-color: var(--color-surface-muted);
    box-shadow: none;
}
.search-input:focus {
    background-color: var(--color-surface);
}
/* Joined to the input; its focus ring sits over the input's border. */
.search-button {
    position: relative;
    padding: 0 16px 0 14px;
    border-radius: 0 var(--radius-pill) var(--radius-pill) 0;
    box-shadow: none;
}
</style>
