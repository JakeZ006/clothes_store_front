<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// Shared by HandleInertiaRequests on every page: { items, count, total }
const page = usePage();
const cart = computed(() => page.props.cart);

// Only true for the IP addresses allowed into the admin pages.
const isAdmin = computed(() => page.props.isAdmin);

// Admin dropdown: opens on click, closes on Escape, an outside click, or choosing a page.
const adminMenu = ref(null);
const adminOpen = ref(false);
const closeAdmin = () => {
    adminOpen.value = false;
};
const closeAdminOnOutsideClick = (event) => {
    if (adminMenu.value && !adminMenu.value.contains(event.target)) {
        closeAdmin();
    }
};
onMounted(() => document.addEventListener('click', closeAdminOnOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', closeAdminOnOutsideClick));

</script>

<template>
    <header class="navbar">
        <div class="navbar-inner">
            <Link href="/products" class="home-button" aria-label="Home">
                <svg class="home-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5 12 3l9 7.5" />
                    <path d="M5 9.5V21h14V9.5" />
                    <path d="M10 21v-6h4v6" />
                </svg>
                <span class="home-label">Home</span>
            </Link>

            <form  class="search" action="/products" method="get" role="search">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <input class="field search-input" type="search" name="search"
                    placeholder="Search products, brands, materials…" aria-label="Search products" />
                <button class="btn btn-primary search-button" type="submit">Search</button>
            </form>

            <div class="nav-actions">
                <!-- Admin pages, grouped in a click-to-open menu. Hidden unless the visitor's IP is allowed. -->
                <div v-if="isAdmin" ref="adminMenu" class="admin-menu" @keydown.esc="closeAdmin">
                    <button type="button" class="nav-link" aria-haspopup="true" aria-controls="admin-popup"
                        :aria-expanded="adminOpen" aria-label="Admin" @click="adminOpen = !adminOpen">
                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z" />
                        </svg>
                        <span class="nav-label">Admin</span>
                        <svg class="chevron" :class="{ open: adminOpen }" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <ul v-show="adminOpen" id="admin-popup" class="admin-popup">
                        <li>
                            <Link href="/analytics" class="admin-item" @click="closeAdmin">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" />
                                </svg>
                                Analytics
                            </Link>
                        </li>
                        <li>
                            <Link href="/products/create" class="admin-item" @click="closeAdmin">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M12 5v14M5 12h14" />
                                </svg>
                                Add product
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="cart-menu">
                    <Link href="/checkout" class="cart-button">
                        <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="20" r="1.5" />
                            <circle cx="18" cy="20" r="1.5" />
                            <path d="M2 3h3l2.6 12.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21.5 7H6.2" />
                        </svg>
                        <span v-if="cart.count" class="cart-count">{{ cart.count }}</span>
                        <span class="sr-only">Cart, {{ cart.count }} items</span>
                    </Link>

                    <div class="cart-popup">
                        <div class="cart-panel">
                            <p v-if="!cart.count" class="cart-empty">Your cart is empty.</p>

                            <template v-else>
                                <ul class="cart-lines">
                                    <li v-for="item in cart.items" :key="item.id" class="cart-line">
                                        <span class="line-swatch" :style="{ backgroundColor: item.colour }"></span>
                                        <span class="line-name">
                                            {{ item.name }}
                                            <span class="line-meta">{{ item.size }} · × {{ item.quantity }}</span>
                                        </span>
                                        <span class="line-price">£{{ item.line_total }}</span>
                                    </li>
                                </ul>

                                <p class="cart-total">
                                    <span>Total</span>
                                    <span>£{{ cart.total }}</span>
                                </p>

                                <Link href="/checkout" class="btn btn-accent checkout-button">Go to checkout</Link>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.navbar {
    position: sticky;
    top: 0;
    z-index: 10;
    background-color: var(--color-surface);
    border-bottom: 1px solid var(--color-border);
}
/* Three columns: Home | search | cart. The equal side columns keep the search bar centred. */
.navbar-inner {
    display: grid;
    grid-template-columns: 1fr minmax(0, 560px) 1fr;
    align-items: center;
    gap: 16px;
    max-width: 1200px;
    margin: auto;
    padding: 12px 24px;
}
.home-button {
    justify-self: start;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: var(--radius-control);
    font-weight: 600;
    color: var(--color-text);
}
.home-button:hover {
    background-color: var(--color-surface-hover);
}
.home-icon {
    width: 20px;
    height: 20px;
}
/* Right-hand column: Admin menu and the cart. */
.nav-actions {
    justify-self: end;
    display: flex;
    align-items: center;
    gap: 4px;
}
.nav-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: var(--radius-control);
    font-weight: 600;
    color: var(--color-text);
    white-space: nowrap;
    cursor: pointer;
}
.nav-link:hover {
    background-color: var(--color-surface-hover);
}
.nav-icon {
    width: 20px;
    height: 20px;
}
.chevron {
    width: 16px;
    height: 16px;
    transition: transform 0.15s;
}
.chevron.open {
    transform: rotate(180deg);
}
/* Admin dropdown, styled like the cart popup panel. */
.admin-menu {
    position: relative;
}
.admin-popup {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    z-index: 20;
    min-width: 200px;
    padding: 6px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
}
.admin-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: var(--radius-control);
    font-weight: 600;
    color: var(--color-text);
    white-space: nowrap;
}
.admin-item:hover {
    background-color: var(--color-surface-hover);
}
/* Wrapper for the icon and its popup, so hovering either one keeps the popup open. */
.cart-menu {
    position: relative;
}
.cart-button {
    position: relative;
    display: inline-flex;
    padding: 8px;
    border-radius: var(--radius-control);
}
.cart-button:hover {
    background-color: var(--color-surface-hover);
}
.cart-icon {
    width: 24px;
    height: 24px;
    color: var(--color-text);
}
.cart-count {
    position: absolute;
    top: 0;
    right: 0;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: var(--radius-pill);
    background-color: var(--color-accent);
    color: var(--color-on-accent);
    font-size: 0.6875rem;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
}

/* Hidden until the icon or popup is hovered, or focused with the keyboard.
   The padding-top bridges the gap below the icon, so the mouse can move into the popup. */
.cart-popup {
    position: absolute;
    top: 100%;
    right: 0;
    z-index: 20;
    width: 320px;
    padding-top: 8px;
    visibility: hidden;
    opacity: 0;
    transform: translateY(-4px);
    transition: opacity 0.15s, transform 0.15s, visibility 0.15s;
}
.cart-menu:hover .cart-popup,
.cart-menu:focus-within .cart-popup {
    visibility: visible;
    opacity: 1;
    transform: none;
}
.cart-panel {
    padding: 16px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
}
.cart-empty {
    color: var(--color-text-muted);
    text-align: center;
}
.cart-lines {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 260px;
    overflow-y: auto;
}
.cart-line {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.875rem;
}
.line-swatch {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border: 1px solid var(--color-border-swatch);
    border-radius: var(--radius-control);
}
.line-name {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-width: 0;
    font-weight: 600;
}
.line-meta {
    font-weight: 400;
    color: var(--color-text-muted);
}
.line-price {
    font-weight: 600;
}
.cart-total {
    display: flex;
    justify-content: space-between;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--color-border);
    font-weight: 700;
}
.checkout-button {
    justify-content: center;
    width: 100%;
    margin-top: 12px;
}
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
    border-radius: var(--radius-control) 0 0 var(--radius-control);
    background-color: var(--color-surface-muted);
}
.search-input:focus {
    background-color: var(--color-surface);
}
.search-button {
    border-radius: 0 var(--radius-control) var(--radius-control) 0;
}

@media (max-width: 640px) {
    .home-label {
        display: none;
    }
    .nav-label {
        display: none;
    }
    .navbar-inner {
        grid-template-columns: auto 1fr auto;
        padding-left: 16px;
        padding-right: 16px;
    }
}
</style>
