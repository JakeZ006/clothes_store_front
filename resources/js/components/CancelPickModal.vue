<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import BaseModal from '@/components/BaseModal.vue';
import { plural } from '@/lib/picking';
import pickingRoutes from '@/routes/picking';

const props = defineProps({
    // The open pick list being cancelled; null keeps the modal closed.
    list: { type: Object, default: null },
    // [{ value, label }] from App\Enums\PickListCancelReason.
    reasons: { type: Array, required: true },
});

const emit = defineEmits(['close']);

const form = useForm({ reason: null });

const shelves = computed(() =>
    props.list?.in_hand_count === 1 ? 'its shelf' : 'their shelves',
);

const close = () => {
    if (!form.processing) {
        emit('close');
    }
};

function submit() {
    form.delete(pickingRoutes.destroy.url(props.list.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}

// A fresh form each time it opens, so the last reason isn't pre-chosen.
watch(
    () => props.list,
    (list) => {
        if (list) {
            form.reset();
            form.clearErrors();
        }
    },
);
</script>

<template>
    <BaseModal
        :open="list !== null"
        as="form"
        labelledby="cancel-pick-title"
        aria-describedby="cancel-pick-text"
        width="440px"
        :locked="form.processing"
        @close="close"
        @submit.prevent="submit"
    >
        <template v-if="list">
            <h2 id="cancel-pick-title" class="modal-title">
                Cancel pick list #{{ list.id }}?
            </h2>
            <p id="cancel-pick-text" class="modal-text">
                Its units still to pick go back in the queue for another list.
                <strong v-if="list.in_hand_count">
                    {{ plural(list.in_hand_count, 'picked unit') }} must go back
                    on {{ shelves }}.
                </strong>
                Anything already scanned in at consolidation stays there.
            </p>

            <fieldset class="reasons">
                <legend class="legend">
                    Why is it being cancelled?
                    <span class="required" aria-hidden="true">*</span>
                </legend>
                <label
                    v-for="(reason, index) in reasons"
                    :key="reason.value"
                    class="reason"
                >
                    <input
                        v-model="form.reason"
                        v-focus="index === 0"
                        type="radio"
                        name="reason"
                        :value="reason.value"
                        required
                    />
                    {{ reason.label }}
                </label>
            </fieldset>

            <p
                v-if="form.errors.reason || form.errors.pick_list"
                class="form-error"
                role="alert"
            >
                {{ form.errors.reason ?? form.errors.pick_list }}
            </p>

            <div class="actions">
                <button
                    type="button"
                    class="btn btn-outline"
                    :disabled="form.processing"
                    @click="close"
                >
                    Keep picking
                </button>
                <button
                    type="submit"
                    class="btn btn-danger"
                    :disabled="form.processing || !form.reason"
                >
                    {{ form.processing ? 'Cancelling…' : 'Cancel pick list' }}
                </button>
            </div>
        </template>
    </BaseModal>
</template>

<style scoped>
.modal-text strong {
    color: var(--color-text);
}
.reasons {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-top: 20px;
    padding: 0;
    border: 0;
}
.legend {
    margin-bottom: 6px;
    font-weight: 600;
}
.required {
    color: var(--color-danger);
}
.reason {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: var(--radius-control);
    cursor: pointer;
}
.reason:hover {
    background-color: var(--color-surface-hover);
}
.reason input {
    accent-color: var(--color-accent);
}
.form-error {
    margin-top: 8px;
}
.actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 24px;
}

@media (max-width: 640px) {
    .actions {
        flex-direction: column-reverse;
    }
    .actions .btn {
        justify-content: center;
        width: 100%;
    }
}
</style>
