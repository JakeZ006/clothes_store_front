<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthPromptModal from '@/components/AuthPromptModal.vue';
import GarmentArt from '@/components/products/GarmentArt.vue';
import { checkout } from '@/routes';

// Shared by HandleInertiaRequests on every page: { items, count, total }
const page = usePage();
const cart = computed(() => page.props.cart);

// The logged-in account, or null for a guest. Guests can fill a cart, but the basket asks them
// to sign up first: only accounts can check out.
const user = computed(() => page.props.auth?.user ?? null);
const authPromptOpen = ref(false);

// The cart icon and the checkout button: a link to checkout for an account, or for a guest a
// button that opens the sign-up prompt.
const checkoutTag = computed(() => (user.value ? Link : 'button'));
const checkoutAttrs = computed(() =>
    user.value
        ? { href: checkout.url() }
        : {
              type: 'button',
              'aria-haspopup': 'dialog',
              onClick: () => (authPromptOpen.value = true),
          },
);
</script>

<template>
    <!-- Wrapper for the icon and its popup, so hovering either one keeps the popup open. -->
    <div class="cart-menu">
        <component :is="checkoutTag" v-bind="checkoutAttrs" class="cart-button">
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
            <span v-if="cart.count" class="cart-count">{{ cart.count }}</span>
            <span class="sr-only">Cart, {{ cart.count }} items</span>
        </component>

        <div class="cart-popup">
            <div class="cart-panel">
                <p v-if="!cart.count" class="muted cart-empty">
                    Your cart is empty.
                </p>

                <template v-else>
                    <ul class="cart-lines">
                        <li
                            v-for="item in cart.items"
                            :key="item.id"
                            class="cart-line"
                        >
                            <span class="line-swatch">
                                <GarmentArt
                                    :name="item.name"
                                    :colour="item.colour"
                                />
                            </span>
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

                    <component
                        :is="checkoutTag"
                        v-bind="checkoutAttrs"
                        class="btn btn-accent btn-block checkout-button"
                        >Go to checkout</component
                    >
                </template>
            </div>
        </div>
    </div>

    <AuthPromptModal v-model="authPromptOpen" />
</template>

<style scoped>
.cart-menu {
    position: relative;
}
.cart-button {
    position: relative;
    display: inline-flex;
    padding: 8px;
    border-radius: var(--radius-control);
    cursor: pointer;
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
    height: 40px;
    overflow: hidden;
    border: 1px solid var(--color-border);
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
    margin-top: 12px;
}
</style>
