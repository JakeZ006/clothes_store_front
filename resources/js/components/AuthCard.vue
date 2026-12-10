<script setup>
// Centred card shared by the login and sign-up pages.
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <main class="page auth-page">
        <section class="auth-card">
            <h1 class="auth-title">{{ title }}</h1>
            <p v-if="subtitle" class="auth-subtitle">{{ subtitle }}</p>
            <slot />
        </section>
    </main>
</template>

<style scoped>
.auth-page {
    display: flex;
    justify-content: center;
    padding-top: 48px;
}
.auth-card {
    width: 100%;
    max-width: 420px;
    padding: 32px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
}
.auth-title {
    font-size: 1.5rem;
    font-weight: 700;
}
.auth-subtitle {
    margin-top: 4px;
    color: var(--color-text-muted);
}
/* Form pieces used by both pages' slots. */
.auth-card :slotted(form) {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-top: 24px;
}
.auth-card :slotted(.auth-check) {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.875rem;
}
.auth-card :slotted(.auth-submit) {
    justify-content: center;
    width: 100%;
}
.auth-card :slotted(.auth-submit:disabled) {
    opacity: 0.6;
    cursor: wait;
}
.auth-card :slotted(.auth-switch) {
    margin-top: 20px;
    font-size: 0.875rem;
    color: var(--color-text-muted);
    text-align: center;
}
.auth-card :slotted(.auth-switch a) {
    font-weight: 600;
    color: var(--color-accent);
}
</style>
