<script setup>
import { onBeforeUnmount, watch } from 'vue';

// A centred dialog over a dimmed page, with a close button. Closes on Escape and on a click
// outside it, unless `locked` (e.g. while a request is in flight).
//
// Anything else passed in (e.g. @submit, aria-describedby) goes on the dialog element, so with
// as="form" the dialog is the form.
defineOptions({ inheritAttrs: false });

const props = defineProps({
    open: { type: Boolean, default: false },
    // The dialog element: 'div', or 'form' when the dialog is a form.
    as: { type: String, default: 'div' },
    // id of the heading that names the dialog.
    labelledby: { type: String, required: true },
    width: { type: String, default: '400px' },
    locked: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const close = () => {
    if (!props.locked) {
        emit('close');
    }
};

const onKeydown = (event) => {
    if (event.key === 'Escape') {
        close();
    }
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            document.addEventListener('keydown', onKeydown);
        } else {
            document.removeEventListener('keydown', onKeydown);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div v-if="open" class="backdrop" @click.self="close">
                <component
                    :is="as"
                    class="modal"
                    role="dialog"
                    aria-modal="true"
                    :aria-labelledby="labelledby"
                    :style="{ maxWidth: width }"
                    v-bind="$attrs"
                >
                    <button
                        type="button"
                        class="close"
                        aria-label="Close"
                        @click="close"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>

                    <slot />
                </component>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.backdrop {
    position: fixed;
    inset: 0;
    z-index: 50;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background-color: rgb(0 0 0 / 0.45);
}
.modal {
    position: relative;
    width: 100%;
    padding: 28px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-card-hover);
}
.close {
    position: absolute;
    top: 12px;
    right: 12px;
    display: inline-flex;
    padding: 6px;
    border-radius: var(--radius-control);
    color: var(--color-text-muted);
    cursor: pointer;
}
.close:hover {
    background-color: var(--color-surface-hover);
}
.close svg {
    width: 18px;
    height: 18px;
}
/* Heading and body text inside any modal: <h2 class="modal-title">, <p class="modal-text">. */
.modal :slotted(.modal-title) {
    padding-right: 28px; /* clear of the close button */
    font-size: 1.25rem;
    font-weight: 700;
}
.modal :slotted(.modal-text) {
    margin-top: 8px;
    color: var(--color-text-muted);
}
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.15s;
}
.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}
</style>
