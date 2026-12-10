<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import AuthCard from '@/components/AuthCard.vue';
import { login } from '@/routes';
import registerRoutes from '@/routes/register';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

// [field, label, input type, autocomplete]
const FIELDS = [
    ['name', 'Full name', 'text', 'name'],
    ['email', 'Email', 'email', 'email'],
    ['password', 'Password', 'password', 'new-password'],
    ['password_confirmation', 'Confirm password', 'password', 'new-password'],
];

function submit() {
    form.post(registerRoutes.store.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Create an account" />
    <AppHeader />

    <AuthCard
        title="Create an account"
        subtitle="You need an account to check out. Your basket is kept."
    >
        <form novalidate @submit.prevent="submit">
            <label
                v-for="([name, label, type, autocomplete], index) in FIELDS"
                :key="name"
                class="form-field"
            >
                <span class="form-label">{{ label }}</span>
                <input
                    v-model="form[name]"
                    v-focus="index === 0"
                    class="field form-input"
                    :type="type"
                    :autocomplete="autocomplete"
                    required
                    :aria-invalid="!!form.errors[name]"
                />
                <span v-if="form.errors[name]" class="form-error">{{
                    form.errors[name]
                }}</span>
            </label>

            <button
                type="submit"
                class="btn btn-primary auth-submit"
                :disabled="form.processing"
            >
                Create account
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <Link :href="login.url()">Log in</Link>
        </p>
    </AuthCard>
</template>
