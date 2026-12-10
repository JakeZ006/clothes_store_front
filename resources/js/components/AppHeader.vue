<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { analytics, checkout } from '@/routes';
import productRoutes from '@/routes/products';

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
// Light/dark theme. The initial class is set by app.blade.php before paint; this keeps it in sync.
// Read straight away rather than on mount, so the icon doesn't play its swap animation on page load.
const isDark = ref(document.documentElement.classList.contains('dark'));

const applyTheme = (dark) => {
    isDark.value = dark;
    document.documentElement.classList.toggle('dark', dark);
    try {
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    } catch {
        // Storage unavailable (e.g. private mode): the choice lasts for this page only.
    }
};

// How long the new theme takes to spread across the page.
const THEME_REVEAL_MS = 500;

/**
 * Switch theme, with the new colours spreading out in a circle from the toggle.
 *
 * Uses the View Transitions API: the browser snapshots the old page, we switch theme, and the
 * new page is revealed through a growing circle. Browsers without it, and visitors who ask
 * for reduced motion, get an instant switch.
 */
const toggleTheme = async (event) => {
    const dark = !isDark.value;
    const reduceMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    if (!document.startViewTransition || reduceMotion) {
        applyTheme(dark);
        return;
    }

    // The circle starts at the centre of the toggle and grows to reach the farthest corner.
    const button = event.currentTarget.getBoundingClientRect();
    const x = button.left + button.width / 2;
    const y = button.top + button.height / 2;
    const radius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    // Marks this transition as the theme switch, so app.css only replaces the default
    // cross-fade here and not on any other view transition.
    const root = document.documentElement;
    root.dataset.themeTransition = '';

    const transition = document.startViewTransition(async () => {
        applyTheme(dark);
        await nextTick();
    });

    transition.finished.finally(() => delete root.dataset.themeTransition);

    try {
        await transition.ready;
    } catch {
        return; // Skipped by the browser: the theme has still changed, just without the animation.
    }

    root.animate(
        {
            clipPath: [
                `circle(0px at ${x}px ${y}px)`,
                `circle(${radius}px at ${x}px ${y}px)`,
            ],
        },
        {
            duration: THEME_REVEAL_MS,
            easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
            pseudoElement: '::view-transition-new(root)',
        },
    );
};

onMounted(() => {
    document.addEventListener('click', closeAdminOnOutsideClick);
});
onBeforeUnmount(() =>
    document.removeEventListener('click', closeAdminOnOutsideClick),
);
</script>

<template>
    <header class="navbar">
        <div class="navbar-inner">
            <!-- Left-hand column: Home and the theme toggle. -->
            <div class="nav-start">
                <Link
                    :href="productRoutes.index.url()"
                    class="home-button"
                    aria-label="Home"
                >
                    <svg
                        class="home-icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M3 10.5 12 3l9 7.5" />
                        <path d="M5 9.5V21h14V9.5" />
                        <path d="M10 21v-6h4v6" />
                    </svg>
                    <span class="home-label">Home</span>
                </Link>

                <button
                    type="button"
                    class="theme-button"
                    :aria-label="
                        isDark ? 'Switch to light mode' : 'Switch to dark mode'
                    "
                    :aria-pressed="isDark"
                    :title="isDark ? 'Light mode' : 'Dark mode'"
                    @click="toggleTheme"
                >
                    <!-- The icons swap with a spin; both sit in the same grid cell while they overlap. -->
                    <Transition name="theme-icon">
                        <!-- Sun, shown in dark mode -->
                        <svg
                            v-if="isDark"
                            class="home-icon theme-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <circle class="sun-core" cx="12" cy="12" r="4" />
                            <path
                                class="sun-rays"
                                d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"
                            />
                        </svg>
                        <!-- Moon, shown in light mode -->
                        <svg
                            v-else
                            class="home-icon theme-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                class="moon"
                                d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"
                            />
                        </svg>
                    </Transition>
                </button>
            </div>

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
                <button class="btn btn-primary search-button" type="submit">
                    Search
                </button>
            </form>

            <div class="nav-actions">
                <!-- Admin pages, grouped in a click-to-open menu. Hidden unless the visitor's IP is allowed. -->
                <div
                    v-if="isAdmin"
                    ref="adminMenu"
                    class="admin-menu"
                    @keydown.esc="closeAdmin"
                >
                    <button
                        type="button"
                        class="nav-link"
                        aria-haspopup="true"
                        aria-controls="admin-popup"
                        :aria-expanded="adminOpen"
                        aria-label="Admin"
                        @click="adminOpen = !adminOpen"
                    >
                        <svg
                            class="nav-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z"
                            />
                        </svg>
                        <span class="nav-label">Admin</span>
                        <svg
                            class="chevron"
                            :class="{ open: adminOpen }"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <ul v-show="adminOpen" id="admin-popup" class="admin-popup">
                        <li>
                            <Link
                                :href="analytics.url()"
                                class="admin-item"
                                @click="closeAdmin"
                            >
                                <svg
                                    class="nav-icon"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M4 20V10M10 20V4M16 20v-7M22 20H2"
                                    />
                                </svg>
                                Analytics
                            </Link>
                        </li>
                        <li>
                            <Link
                                :href="productRoutes.create.url()"
                                class="admin-item"
                                @click="closeAdmin"
                            >
                                <svg
                                    class="nav-icon"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    aria-hidden="true"
                                >
                                    <path d="M12 5v14M5 12h14" />
                                </svg>
                                Add product
                            </Link>
                        </li>
                    </ul>
                </div>

                <div class="cart-menu">
                    <Link :href="checkout.url()" class="cart-button">
                        <svg
                            class="cart-icon"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="9" cy="20" r="1.5" />
                            <circle cx="18" cy="20" r="1.5" />
                            <path
                                d="M2 3h3l2.6 12.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21.5 7H6.2"
                            />
                        </svg>
                        <span v-if="cart.count" class="cart-count">{{
                            cart.count
                        }}</span>
                        <span class="sr-only"
                            >Cart, {{ cart.count }} items</span
                        >
                    </Link>

                    <div class="cart-popup">
                        <div class="cart-panel">
                            <p v-if="!cart.count" class="cart-empty">
                                Your cart is empty.
                            </p>

                            <template v-else>
                                <ul class="cart-lines">
                                    <li
                                        v-for="item in cart.items"
                                        :key="item.id"
                                        class="cart-line"
                                    >
                                        <span
                                            class="line-swatch"
                                            :style="{
                                                backgroundColor: item.colour,
                                            }"
                                        ></span>
                                        <span class="line-name">
                                            {{ item.name }}
                                            <span class="line-meta"
                                                >{{ item.size }} · ×
                                                {{ item.quantity }}</span
                                            >
                                        </span>
                                        <span class="line-price"
                                            >£{{ item.line_total }}</span
                                        >
                                    </li>
                                </ul>

                                <p class="cart-total">
                                    <span>Total</span>
                                    <span>£{{ cart.total }}</span>
                                </p>

                                <Link
                                    :href="checkout.url()"
                                    class="btn btn-accent checkout-button"
                                    >Go to checkout</Link
                                >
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
.nav-start {
    justify-self: start;
    display: flex;
    align-items: center;
    gap: 4px;
}
.theme-button {
    /* A one-cell grid, so the outgoing and incoming icons overlap while they swap. */
    display: inline-grid;
    padding: 8px;
    border-radius: var(--radius-control);
    color: var(--color-text);
    cursor: pointer;
}
.theme-button:hover {
    background-color: var(--color-surface-hover);
}
.theme-icon {
    grid-area: 1 / 1;
    /* The shapes grow on hover; don't clip the sun's rays at the icon's edges. */
    overflow: visible;
}
/* Icon swap: the old icon spins out one way while the new one spins in, growing from half size. */
.theme-icon-enter-active,
.theme-icon-leave-active {
    transition:
        transform 0.4s cubic-bezier(0.4, 0, 0.2, 1),
        opacity 0.3s ease;
}
.theme-icon-enter-from {
    opacity: 0;
    transform: rotate(-90deg) scale(0.5);
}
.theme-icon-leave-to {
    opacity: 0;
    transform: rotate(90deg) scale(0.5);
}
/*
 * Hover (and keyboard focus): the icon grows; the sun's rays turn and its centre swells a little more;
 * the moon rocks back.
 * These move the shapes inside the icon, not the icon itself, whose transform the swap above uses:
 * the pointer is still over the button just after a click, and a hover transform on the icon would
 * cancel the swap.
 */
.sun-rays,
.sun-core,
.moon {
    transform-box: view-box;
    transform-origin: center;
    transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); /* slight overshoot */
}
.theme-button:hover .sun-rays,
.theme-button:focus-visible .sun-rays {
    transform: rotate(45deg) scale(1.2);
}
.theme-button:hover .sun-core,
.theme-button:focus-visible .sun-core {
    transform: scale(1.35);
}
.theme-button:hover .moon,
.theme-button:focus-visible .moon {
    transform: rotate(-20deg) scale(1.2);
}
@media (prefers-reduced-motion: reduce) {
    .theme-icon-enter-active,
    .theme-icon-leave-active,
    .sun-rays,
    .sun-core,
    .moon {
        transition: none;
    }
    .theme-button:hover .sun-rays,
    .theme-button:focus-visible .sun-rays,
    .theme-button:hover .sun-core,
    .theme-button:focus-visible .sun-core,
    .theme-button:hover .moon,
    .theme-button:focus-visible .moon {
        transform: none;
    }
}
.home-button {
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
    transition:
        opacity 0.15s,
        transform 0.15s,
        visibility 0.15s;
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
