<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CartMenu from '@/components/header/CartMenu.vue';
import NavMenu from '@/components/header/NavMenu.vue';
import SearchBar from '@/components/header/SearchBar.vue';
import { login, register } from '@/routes';
import productRoutes from '@/routes/products';

// The logged-in account, or null for a guest.
const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

const appName = import.meta.env.VITE_APP_NAME || 'Clothes Store';
</script>

<template>
    <header class="navbar">
        <div class="navbar-inner">
            <!-- Left-hand column: Home. -->
            <div class="nav-start">
                <Link
                    :href="productRoutes.index.url()"
                    class="home-button"
                    :aria-label="`${appName} home`"
                >
                    <!-- The favicon's mark: a T-shirt on the accent colour. -->
                    <svg
                        class="home-icon"
                        viewBox="0 0 64 64"
                        aria-hidden="true"
                    >
                        <rect
                            width="64"
                            height="64"
                            rx="16"
                            class="logo-tile"
                        />
                        <path
                            d="M25 13.5Q32 20.5 39 13.5L43 13.5L53 21L48.5 30L43.5 27.5V50.5H20.5V27.5L15.5 30L11 21L21 13.5Z"
                            fill="#fff"
                            stroke="#fff"
                            stroke-width="2.5"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <span class="home-label">{{ appName }}</span>
                </Link>
            </div>

            <SearchBar />

            <div class="nav-actions">
                <!-- Guests: Log in and Sign up stay in the bar. -->
                <template v-if="!user">
                    <Link :href="login.url()" class="nav-link">Log in</Link>
                    <Link
                        :href="register.url()"
                        class="btn btn-primary nav-signup"
                        >Sign up</Link
                    >
                </template>

                <CartMenu />
                <NavMenu />
            </div>
        </div>
    </header>
</template>

<style scoped>
.navbar {
    position: sticky;
    top: 0;
    z-index: 10;
    background-color: var(--color-surface-overlay);
    backdrop-filter: saturate(180%) blur(12px);
    border-bottom: 1px solid var(--color-border);
    box-shadow: var(--shadow-xs);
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
.nav-start {
    justify-self: start;
    display: flex;
    align-items: center;
    gap: 4px;
}
.home-button {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 6px 10px 6px 6px;
    border-radius: var(--radius-control);
    font-weight: 700;
    letter-spacing: -0.015em;
    white-space: nowrap;
    color: var(--color-text);
    transition: background-color 0.15s;
}
.home-button:hover {
    background-color: var(--color-surface-hover);
}
.home-icon {
    width: 28px;
    height: 28px;
    flex-shrink: 0;
    filter: drop-shadow(0 3px 6px rgb(82 77 216 / 0.35));
}
.logo-tile {
    fill: var(--color-accent);
}
/* Right-hand column: Log in / Sign up for guests, the cart and the menu. */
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
.nav-signup {
    height: 36px;
    padding: 0 14px;
}

@media (max-width: 640px) {
    .home-label {
        display: none;
    }
    .navbar-inner {
        grid-template-columns: auto 1fr auto;
        padding-left: 16px;
        padding-right: 16px;
    }
}
</style>
