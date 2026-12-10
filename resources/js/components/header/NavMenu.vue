<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import ThemeToggle from '@/components/header/ThemeToggle.vue';
import { analytics, logout } from '@/routes';
import adminUserRoutes from '@/routes/admin/users';
import consolidationRoutes from '@/routes/consolidation';
import packingRoutes from '@/routes/packing';
import pickingRoutes from '@/routes/picking';
import productRoutes from '@/routes/products';

const page = usePage();

// Staff links, only on an IP address allowed into the staff pages.
// isStaff: pickers and admins (Picking, Consolidation, Packing). isAdmin: admins only (Analytics, Add product, Users).
const isStaff = computed(() => page.props.isStaff);
const isAdmin = computed(() => page.props.isAdmin);

// The logged-in account, or null for a guest.
const user = computed(() => page.props.auth?.user ?? null);

// Menu (account, theme, staff pages, log out). Opens while the mouse is over it, or on a click, tap
// or Enter on its button. Escape, a click outside, or tabbing away closes it. menuOpen drives both
// the popup and the button's aria-expanded, so screen readers hear the same state that's on screen.
const menu = ref(null);
const menuButton = ref(null);
const menuOpen = ref(false);

const openMenuOnHover = (event) => {
    if (event.pointerType === 'mouse') {
        menuOpen.value = true;
    }
};
const closeMenuOnLeave = (event) => {
    if (event.pointerType === 'mouse') {
        menuOpen.value = false;
    }
};
// A mouse click lands while hovering has already opened the menu, so it keeps it open rather than
// toggling it shut. Taps and the keyboard (Enter, Space) toggle.
const onMenuButtonClick = (event) => {
    menuOpen.value = event.pointerType === 'mouse' ? true : !menuOpen.value;
};
const closeMenuOnFocusOut = (event) => {
    if (!menu.value?.contains(event.relatedTarget)) {
        menuOpen.value = false;
    }
};
const closeMenuOnOutsideClick = (event) => {
    if (menu.value && !menu.value.contains(event.target)) {
        menuOpen.value = false;
    }
};
const closeMenuOnEscape = (event) => {
    if (event.key !== 'Escape' || !menuOpen.value) {
        return;
    }

    menuOpen.value = false;
    // Hand focus back to the button if it was inside the menu, so keyboard users aren't stranded.
    if (menu.value?.contains(document.activeElement)) {
        menuButton.value?.focus();
    }
};

onMounted(() => {
    document.addEventListener('pointerdown', closeMenuOnOutsideClick);
    document.addEventListener('keydown', closeMenuOnEscape);
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', closeMenuOnOutsideClick);
    document.removeEventListener('keydown', closeMenuOnEscape);
});
</script>

<template>
    <!-- Menu: account, theme, staff pages and log out. Opens on hover, click, tap or Enter. -->
    <div
        ref="menu"
        class="menu"
        @pointerenter="openMenuOnHover"
        @pointerleave="closeMenuOnLeave"
        @focusout="closeMenuOnFocusOut"
    >
        <button
            ref="menuButton"
            type="button"
            class="menu-button"
            aria-label="Menu"
            aria-controls="nav-menu"
            :aria-expanded="menuOpen"
            @click="onMenuButtonClick"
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
                <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div id="nav-menu" class="menu-popup" :class="{ open: menuOpen }">
            <div class="menu-panel">
                <div v-if="user" class="menu-user">
                    <span class="menu-user-name">{{ user.name }}</span>
                    <span class="menu-user-email">{{ user.email }}</span>
                </div>

                <ul class="menu-section">
                    <li>
                        <!-- Its root button picks up .menu-item from this component's styles. -->
                        <ThemeToggle class="menu-item" />
                    </li>
                </ul>

                <!-- Staff pages, on an allowed IP: pickers see Picking, admins see everything. -->
                <template v-if="isStaff">
                    <p class="menu-heading">
                        {{ isAdmin ? 'Admin' : 'Staff' }}
                    </p>
                    <ul class="menu-section">
                        <li v-if="isAdmin">
                            <Link :href="analytics.url()" class="menu-item">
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
                                :href="pickingRoutes.index.url()"
                                class="menu-item"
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
                                        d="M9 4h6v3H9zM9 5.5H6v15h12v-15h-3"
                                    />
                                    <path d="m9 13 2 2 4-4" />
                                </svg>
                                Picking
                            </Link>
                        </li>
                        <li>
                            <Link
                                :href="consolidationRoutes.index.url()"
                                class="menu-item"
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
                                        d="M3 4h7v7H3zM14 4h7v7h-7zM3 15h7v5H3zM14 15h7v5h-7z"
                                    />
                                </svg>
                                Consolidation
                            </Link>
                        </li>
                        <li>
                            <Link
                                :href="packingRoutes.index.url()"
                                class="menu-item"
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
                                        d="M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"
                                    />
                                </svg>
                                Packing
                            </Link>
                        </li>
                        <li v-if="isAdmin">
                            <Link
                                :href="productRoutes.create.url()"
                                class="menu-item"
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
                        <li v-if="isAdmin">
                            <Link
                                :href="adminUserRoutes.index.url()"
                                class="menu-item"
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
                                    <circle cx="9" cy="8" r="3.5" />
                                    <path d="M2.5 20a6.5 6.5 0 0 1 13 0" />
                                    <path
                                        d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"
                                    />
                                </svg>
                                Users
                            </Link>
                        </li>
                    </ul>
                </template>

                <ul v-if="user" class="menu-section">
                    <li>
                        <Link
                            :href="logout.url()"
                            method="post"
                            as="button"
                            class="menu-item"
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
                                <path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11" />
                            </svg>
                            Log out
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Hamburger menu, styled like the cart popup. Opened by the script (menuOpen), not by CSS hover. */
.menu {
    position: relative;
}
.menu-button {
    display: inline-flex;
    padding: 8px;
    border-radius: var(--radius-control);
    color: var(--color-text);
    cursor: pointer;
}
.menu-button:hover,
.menu-button[aria-expanded='true'] {
    background-color: var(--color-surface-hover);
}
.nav-icon {
    width: 20px;
    height: 20px;
}
/* The padding-top bridges the gap below the button, so the mouse can move into the popup. */
.menu-popup {
    position: absolute;
    top: 100%;
    right: 0;
    z-index: 20;
    min-width: 220px;
    padding-top: 8px;
    visibility: hidden;
    opacity: 0;
    transform: translateY(-4px);
    transition:
        opacity 0.15s,
        transform 0.15s,
        visibility 0.15s;
}
.menu-popup.open {
    visibility: visible;
    opacity: 1;
    transform: none;
}
.menu-panel {
    padding: 6px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
}
.menu-user {
    display: flex;
    flex-direction: column;
    padding: 8px 10px 10px;
    border-bottom: 1px solid var(--color-border);
    margin-bottom: 6px;
}
.menu-user-name {
    font-weight: 600;
}
.menu-user-email {
    font-size: 0.8125rem;
    color: var(--color-text-muted);
}
.menu-section + .menu-section {
    margin-top: 6px;
    padding-top: 6px;
    border-top: 1px solid var(--color-border);
}
.menu-heading {
    margin-top: 6px;
    padding: 8px 10px 4px;
    border-top: 1px solid var(--color-border);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--color-text-subtle);
}
.menu-item {
    display: flex;
    width: 100%;
    cursor: pointer;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: var(--radius-control);
    font-weight: 600;
    color: var(--color-text);
    white-space: nowrap;
}
.menu-item:hover {
    background-color: var(--color-surface-hover);
}
</style>
