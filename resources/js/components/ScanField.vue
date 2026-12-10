<script setup>
import { ref } from 'vue';

// A scan box: a barcode scanner types an ID and presses Enter, which submits; typing by hand
// works the same. Used by consolidation (units) and packing (orders), which do the submitting.
// Focus never scrolls the page, so scanning from further down leaves it where it was.
defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    placeholder: { type: String, required: true },
    hint: { type: String, required: true },
    button: { type: String, required: true },
    // A request is in flight: no second submit.
    busy: { type: Boolean, default: false },
});

const value = defineModel({ type: String, default: '' });
const emit = defineEmits(['submit']);
const input = ref(null);

defineExpose({
    focus: () => input.value?.focus({ preventScroll: true }),
});
</script>

<template>
    <form @submit.prevent="emit('submit', value.trim())">
        <label :for="id" class="label">{{ label }}</label>
        <div class="row">
            <input
                :id="id"
                ref="input"
                v-model="value"
                v-focus.keep-scroll
                class="field scan-input"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                :placeholder="placeholder"
                :aria-describedby="`${id}-hint`"
                :readonly="busy"
            />
            <button
                type="submit"
                class="btn btn-accent"
                :disabled="busy || value.trim() === ''"
            >
                {{ button }}
            </button>
        </div>
        <p :id="`${id}-hint`" class="muted hint">{{ hint }}</p>
    </form>
</template>

<style scoped>
.label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
}
.row {
    display: flex;
    gap: 8px;
}
.scan-input {
    flex: 1;
    min-width: 0;
    height: 48px;
    padding: 0 14px;
    font-size: 1.25rem;
    font-variant-numeric: tabular-nums;
}
.row .btn {
    height: 48px;
}
.hint {
    margin-top: 6px;
    font-size: 0.875rem;
}
</style>
