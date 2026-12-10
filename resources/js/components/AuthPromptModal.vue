<script setup>
import { Link } from '@inertiajs/vue3';
import BaseModal from '@/components/BaseModal.vue';
import { login, register } from '@/routes';

// Shown to guests who click the basket: they can fill a cart, but need an account to check out.
const open = defineModel({ type: Boolean, default: false });

// ?checkout=1 makes sign-up and log-in carry on to checkout, basket intact.
const toCheckout = { query: { checkout: 1 } };

const close = () => {
    open.value = false;
};
</script>

<template>
    <BaseModal :open="open" labelledby="auth-prompt-title" @close="close">
        <div class="auth-prompt">
            <h2 id="auth-prompt-title" class="modal-title">
                Create an account to check out
            </h2>
            <p class="modal-text">
                Sign up in a few seconds to see your basket and place your
                order. Everything you’ve added will still be there.
            </p>

            <Link
                v-focus
                :href="register.url(toCheckout)"
                class="btn btn-accent btn-block action"
                @click="close"
                >Sign up</Link
            >
            <p class="switch">
                Already have an account?
                <Link :href="login.url(toCheckout)" @click="close">Log in</Link>
            </p>
        </div>
    </BaseModal>
</template>

<style scoped>
.auth-prompt {
    text-align: center;
}
/* Padded on both sides, so the centred heading stays centred clear of the close button. */
.modal-title {
    padding-left: 28px;
}
.action {
    margin-top: 20px;
}
.switch {
    margin-top: 14px;
    font-size: 0.875rem;
    color: var(--color-text-muted);
}
.switch a {
    font-weight: 600;
    color: var(--color-accent);
}
</style>
