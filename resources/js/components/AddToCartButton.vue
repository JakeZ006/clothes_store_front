<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import cartRoutes from '@/routes/cart';

const props = defineProps({
    productId: { type: Number, required: true },
    quantity: { type: Number, default: 1 },
    large: { type: Boolean, default: false },
});

// 'idle' → 'adding' (request in flight) → 'added' (animation plays) → 'idle'
const status = ref('idle');
const ADDED_DURATION = 900;
let resetTimer;

onBeforeUnmount(() => clearTimeout(resetTimer));

function addToCart() {
    router.post(
        cartRoutes.store.url(props.productId),
        { quantity: props.quantity },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                clearTimeout(resetTimer);
                status.value = 'adding';
            },
            onSuccess: () => {
                status.value = 'added';
                resetTimer = setTimeout(
                    () => (status.value = 'idle'),
                    ADDED_DURATION,
                );
            },
            onError: () => (status.value = 'idle'),
        },
    );
}
</script>

<template>
    <button
        type="button"
        class="btn btn-accent cart-button"
        :class="{ added: status === 'added', large }"
        :disabled="status === 'adding'"
        @click="addToCart"
    >
        <svg
            v-if="status === 'added'"
            class="tick"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="m5 12 5 5 9-10" pathLength="1" />
        </svg>
        <svg
            v-else
            class="trolley"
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
        <span class="label">{{
            status === 'added' ? 'Added' : 'Add to cart'
        }}</span>
    </button>
</template>

<style scoped>
/* min-width stops the button shrinking when the text changes to "Added". */
.cart-button {
    justify-content: center;
    gap: 6px;
    min-width: 118px;
    height: 34px;
    padding: 0 12px;
    font-size: 0.875rem;
    transition:
        background-color 0.2s,
        box-shadow 0.2s;
}
.cart-button svg {
    width: 16px;
    height: 16px;
}

/* Bigger version for the product page. */
.cart-button.large {
    gap: 8px;
    min-width: 180px;
    height: 48px;
    padding: 0 24px;
    font-size: 1rem;
}
.cart-button.large svg {
    width: 20px;
    height: 20px;
}

/* While the request runs, the trolley rolls back and forth. */
.cart-button:disabled .trolley {
    animation: roll 0.3s ease-in-out infinite alternate;
}

/* Added: the button squashes and springs back, a green ring ripples outwards,
   the tick draws itself on and the label slides up into place. */
.cart-button.added,
.cart-button.added:hover {
    background-color: var(--color-success);
    box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.18);
    animation:
        pop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1),
        ripple 0.6s ease-out;
}
.cart-button.added .tick path {
    stroke-dasharray: 1;
    stroke-dashoffset: 1;
    animation: draw 0.3s 0.1s ease-out forwards;
}
.cart-button.added .label {
    animation: slide-up 0.25s ease-out;
}

@keyframes roll {
    from {
        transform: translateX(-2px) rotate(-6deg);
    }
    to {
        transform: translateX(2px) rotate(6deg);
    }
}
@keyframes pop {
    0% {
        transform: scale(1);
    }
    30% {
        transform: scale(0.9);
    }
    100% {
        transform: scale(1);
    }
}
@keyframes ripple {
    from {
        box-shadow: 0 0 0 0
            color-mix(in srgb, var(--color-success) 60%, transparent);
    }
    to {
        box-shadow: 0 0 0 12px transparent;
    }
}
@keyframes draw {
    to {
        stroke-dashoffset: 0;
    }
}
@keyframes slide-up {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

/* Respect the "reduce motion" accessibility setting: keep the colour change, drop the movement. */
@media (prefers-reduced-motion: reduce) {
    .cart-button,
    .cart-button *,
    .cart-button.added .tick path {
        animation: none !important;
        stroke-dashoffset: 0;
    }
}
</style>
