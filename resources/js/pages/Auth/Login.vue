<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import AuthCard from '@/components/AuthCard.vue';
import { register } from '@/routes';
import loginRoutes from '@/routes/login';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(loginRoutes.store.url(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Log in" />
    <AppHeader />

    <AuthCard title="Log in" subtitle="Welcome back. Your basket is kept.">
        <form novalidate @submit.prevent="submit">
            <label class="form-field">
                <span class="form-label">Email</span>
                <input
                    v-model="form.email"
                    v-focus
                    class="field form-input"
                    type="email"
                    autocomplete="email"
                    required
                    :aria-invalid="!!form.errors.email"
                />
                <span v-if="form.errors.email" class="form-error">{{
                    form.errors.email
                }}</span>
            </label>

            <label class="form-field">
                <span class="form-label">Password</span>
                <input
                    v-model="form.password"
                    class="field form-input"
                    type="password"
                    autocomplete="current-password"
                    required
                    :aria-invalid="!!form.errors.password"
                />
                <span v-if="form.errors.password" class="form-error">{{
                    form.errors.password
                }}</span>
            </label>

            <label class="auth-check">
                <input v-model="form.remember" type="checkbox" />
                Remember me
            </label>

            <button
                type="submit"
                class="btn btn-primary auth-submit"
                :disabled="form.processing"
            >
                Log in
            </button>
        </form>

        <p class="auth-switch">
            New here?
            <Link :href="register.url()">Create an account</Link>
        </p>
    </AuthCard>
</template>
